#include <WiFi.h>
#include <DHT.h>
#include <HTTPClient.h>
#include <PubSubClient.h>
#include <ESP32Servo.h>
#include <WiFiUdp.h>
#include <NTPClient.h>
#include <TimeLib.h>

// ── 1. Configurações de Rede e MQTT ───────────────────────
#define WIFI_SSID " -- "
#define WIFI_PASSWORD " -- "

// IP do Servidor XAMPP 
#define SERVER_IP " -- "
#define MQTT_SERVER SERVER_IP
#define MQTT_PORT 1883

// ── 2. Configurações da API PHP e Ficheiros ───────────────
#define API_URL "http://" SERVER_IP "/EstufaInteligente/api/api.php"
// O ESP32 verifica constantemente o estado guardado pela Dashboard
#define URL_ESTADO_LUZ "http://" SERVER_IP "/EstufaInteligente/api/files/atuador_luzTermica/estado.txt"

// ── 3. Definição de Pinos no ESP32 ────────────────────────
#define LED_PIN 26         // Fio de controlo da Luz Térmica (LED)
#define DHTPIN 4           // Fio de dados do Sensor de Temperatura/Humidade
#define DHTTYPE DHT22      // Modelo específico do DHT

// Temporizadores (para evitar bloquear o loop com delays)
#define SENSOR_INTERVAL 5000 // A cada 5s envia temperatura/humidade
#define LUZ_INTERVAL 2000    // A cada 2s lê ordens da Dashboard

// ── Objetos globais ───────────────────────────────────────
DHT dht(DHTPIN, DHTTYPE);
WiFiClient espClient;
PubSubClient mqttClient(espClient);

// Objetos para obter as horas exatas pela Internet (NTP)
WiFiUDP clienteUDP;
char NTP_SERVER[] = "0.pool.ntp.org";
// Deslocamento de 3600 segundos para o Fuso Horário de Portugal (+1h)
NTPClient clienteNTP(clienteUDP, NTP_SERVER, 3600); 

unsigned long lastSensorRead = 0;
unsigned long lastLuzCheck = 0;
unsigned long ultimaTentativaMQTT = 0; 
bool luzTermicaLigada = false; // Flag para evitar spam de mensagens no Serial Monitor

// Protótipo para evitar erros de compilação
void enviarSensor(String nomeSensor, String valor, String hora);

// ── 4. Função: Conexão WiFi ───────────────────────────────
void setup_wifi() {
  delay(10);
  Serial.println();
  Serial.print("A ligar a ");
  Serial.println(WIFI_SSID);

  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);

  // Aguarda até estabelecer conexão
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }

  Serial.println("\nWiFi ligado com sucesso!");
  Serial.print("IP do ESP32: ");
  Serial.println(WiFi.localIP());
}

// ── 5. Função: MQTT ───────────────────────────────────────
// (Mantido por requisitos do projeto, mas a comunicação está a ser feita por HTTP)
void callback(char* topic, byte* payload, unsigned int length) {}

void reconnect_mqtt() {
  unsigned long agora = millis();
  if (agora - ultimaTentativaMQTT > 5000) {
    ultimaTentativaMQTT = agora;
    mqttClient.connect("ESP32Client"); 
  }
}

// ── 6. Função: Obter Horas ────────────────────────────────
void update_time(char *datahora) {
  clienteNTP.update();
  unsigned long epochTime = clienteNTP.getEpochTime();
  // Formata a data/hora para o padrão exato exigido pelo PHP (YYYY-MM-DD HH:MM:SS)
  sprintf(datahora, "%04d-%02d-%02d %02d:%02d:%02d", year(epochTime), month(epochTime), day(epochTime), hour(epochTime), minute(epochTime), second(epochTime));
}

// ── 7. Funções: Envio de Dados (HTTP POST) ────────────────
void enviarSensor(String nome, String valor, String hora) {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  http.begin(API_URL); 
  http.addHeader("Content-Type", "application/x-www-form-urlencoded");
  
  // Monta a query string com os dados formatados
  String postData = "nome=" + nome + "&valor=" + valor + "&hora=" + hora;
  
  http.POST(postData);
  http.end();
}

// Agrupa o envio de todos os sensores lidos na placa
void enviarDados(float temperatura, float humidade, String hora_atual) {
  enviarSensor("sensor_temperatura", String(temperatura, 1), hora_atual);
  enviarSensor("sensor_humidade",    String(humidade, 1), hora_atual);
}

// ── 8. Função: Receção de Ordens (HTTP GET) ───────────────
void verificarEstadoLuzTermica() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  http.begin(URL_ESTADO_LUZ); 
  int httpCode = http.GET();

  if (httpCode == HTTP_CODE_OK) {
    String resposta = http.getString();
    resposta.trim();
    resposta.toLowerCase(); // Limpa e normaliza a resposta

    // O ESP32 é escravo da Dashboard: liga ou desliga o LED físico consoante o ficheiro de texto
    if (resposta == "ligado") {
      if (!luzTermicaLigada) {
        digitalWrite(LED_PIN, HIGH);
        luzTermicaLigada = true;
        Serial.println("💡 LUZ TÉRMICA LIGADA (Ordem da Dashboard)");
      }
    } 
    else if (resposta == "desligado") {
      if (luzTermicaLigada) {
        digitalWrite(LED_PIN, LOW);
        luzTermicaLigada = false;
        Serial.println("💡 LUZ TÉRMICA DESLIGADA (Ordem da Dashboard / Emergência)");
      }
    }
  } else {
    Serial.println("❌ Erro HTTP ao ler o estado da Luz Térmica. Codigo: " + String(httpCode));
  }
  http.end();
}

// ── SETUP INICIAL ─────────────────────────────────────────
void setup() {
  Serial.begin(115200);

  // Configura o Pino e garante que arranca desligado
  pinMode(LED_PIN, OUTPUT); 
  digitalWrite(LED_PIN, LOW); 

  setup_wifi();
  clienteNTP.begin();
  dht.begin();

  mqttClient.setServer(MQTT_SERVER, MQTT_PORT);
  mqttClient.setCallback(callback);

  Serial.println("✅ ESP32 Pronto! À espera de ordens da Dashboard...");
}

// ── CICLO PRINCIPAL ───────────────────────────────────────
void loop() {
  unsigned long agora = millis();
  
  // Atualiza as horas atuais num formato de String que o PHP compreenda
  char datahora[20];
  update_time(datahora);
  String enviaHora = datahora;

  // 1. GESTÃO DOS ATUADORES (Verifica de 2 em 2 segundos)
  if (agora - lastLuzCheck >= LUZ_INTERVAL) {
    lastLuzCheck = agora;
    verificarEstadoLuzTermica();
  }

  // 2. GESTÃO DOS SENSORES (Lê e envia de 5 em 5 segundos)
  if (agora - lastSensorRead >= SENSOR_INTERVAL) {
    lastSensorRead = agora;

    float temp = dht.readTemperature();
    float hum  = dht.readHumidity();

    if (!isnan(temp) && !isnan(hum)) {
      Serial.print("\nData Atual: ");
      Serial.println(enviaHora);
      Serial.print("Temperatura: ");
      Serial.print(temp);
      Serial.print("C | Humidade: ");
      Serial.print(hum);
      Serial.println("%");
      
      if(WiFi.status() == WL_CONNECTED) {
          enviarDados(temp, hum, enviaHora);
      }
    } else {
      Serial.println("[DHT22] Erro na leitura do sensor");
    }
  }
}