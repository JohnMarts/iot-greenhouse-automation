import smbus
import time
import requests
import cv2
from gpiozero import LED, Button

# ── 1. Configuração do Hardware ─────────────────────────────
bus = smbus.SMBus(1)
BH1750_ADDR = 0x23
CMD_HIGH_RES = 0x10

# Atuadores e Botões
led_irrigacao = LED(17)                 # Fio do LED de Irrigação (Pino Físico 11)
led_emergencia = LED(22)                # Fio do LED Vermelho de Emergência (Pino Físico 15)
botao_fisico = Button(27, pull_up=True, bounce_time=0.5) # Fio da Alavanca (Pino Físico 13)

# ── 2. Configuração da API e URLs ───────────────────────────
IP_COMPUTADOR = "--" # <-- Confirmar IP!
API_URL = f"http://{IP_COMPUTADOR}/EstufaInteligente/api/api.php"
URL_UPLOAD = f"http://{IP_COMPUTADOR}/EstufaInteligente/api/upload.php"
URL_ESTADO_IRRIGACAO = f"http://{IP_COMPUTADOR}/EstufaInteligente/api/files/atuador_irrigacao/estado.txt"

# Variáveis de Estado
emergencia_ativa = False
foto_tirada = False  
ultimo_estado_log = ""

# ── 3. Funções de Rede e Sensores ───────────────────────────
def enviar_dados_api(nome, dado):
    try:
        if "atuador" in nome or nome == "emergencia":
            payload = {'nome': nome, 'estado': dado}
        else:
            payload = {'nome': nome, 'valor': dado}
            
        res = requests.post(API_URL, data=payload, timeout=2)
        if res.status_code != 200:
            print(f"Erro do servidor ao guardar {nome} (HTTP {res.status_code})")
    except Exception as e:
        print(f"Falha de rede ao contactar a API: {e}")

def ler_estado_irrigacao_api():
    try:
        resposta = requests.get(URL_ESTADO_IRRIGACAO, timeout=2)
        if resposta.status_code == 200:
            return resposta.text.strip().lower()
    except:
        pass
    return None

def ler_luminosidade():
    try:
        dados = bus.read_i2c_block_data(BH1750_ADDR, CMD_HIGH_RES, 2)
        lux = ((dados[0] << 8) | dados[1]) / 1.2
        return round(lux, 2)
    except:
        return None

# ── 4. Funções da Câmara e Alavanca ─────────────────────────
def capturar_e_enviar_foto():
    print("📷 [SIMULAÇÃO] Webcam desativada temporariamente por falta do cv2.")
    
    try:
        cap = cv2.VideoCapture(0) 
        time.sleep(1.5) 
         
        ret, frame = cap.read()
        if ret:
            nome_ficheiro = 'captura.jpg'
            cv2.imwrite(nome_ficheiro, frame)
            print("✅ Foto guardada! A enviar para o Servidor...")
             
            with open(nome_ficheiro, 'rb') as f:
                files = {'imagem': f}
                res_upload = requests.post(URL_UPLOAD, files=files, timeout=5)
                 
            if res_upload.status_code == 200:
                print("✅ Foto enviada e guardada no servidor com sucesso!")
            else:
                print(f"❌ Erro no upload. Código HTTP: {res_upload.status_code}")
        else:
            print("❌ Erro: Não foi possível ler a imagem da Webcam.")
             
        cap.release() 
    except Exception as e:
        print(f"❌ Erro critico na câmara: {e}")

def ativar_emergencia():
    global emergencia_ativa, foto_tirada
    emergencia_ativa = True
    foto_tirada = False  
    print("\n🚨 ALAVANCA ATIVADA! A forçar sistema abaixo via API...")
    
    # 1. Envia para a API que a emergência está ativa (para o botão da dashboard mudar)
    enviar_dados_api("emergencia", "ativada")
    
    # 2. OBRIGA a API a desligar os atuadores (manda POSTs para a API)
    enviar_dados_api("atuador_irrigacao", "desligado")
    enviar_dados_api("atuador_luzTermica", "desligado")
    
    led_emergencia.blink(on_time=0.5, off_time=0.5)

def desativar_emergencia():
    global emergencia_ativa
    emergencia_ativa = False
    print("\n✅ ALAVANCA DESATIVADA! Sistema a regressar ao normal...")
    led_emergencia.off()   # 🔴 DESLIGA O ALARME VERMELHO!
    enviar_dados_api("emergencia", "0")

# Configuração dos eventos da Alavanca
botao_fisico.when_pressed = ativar_emergencia    
botao_fisico.when_released = desativar_emergencia 

# ── 5. Ciclo Principal ──────────────────────────────────────
print("Sistema Iniciado. A aguardar dados da Dashboard ou da Alavanca...")
enviar_dados_api("emergencia", "0") 

try:
    while True:
        if emergencia_ativa:
            if not foto_tirada:
                capturar_e_enviar_foto()
                foto_tirada = True
            
            # Mantém os atuadores desligados na Dashboard
            enviar_dados_api("sensor_luminosidade", "----")
            enviar_dados_api("sensor_temperatura", "----")
            enviar_dados_api("sensor_humidade", "----")
            enviar_dados_api("atuador_irrigacao", "desligado")
            enviar_dados_api("atuador_luzTermica", "desligado")
            time.sleep(2)
            continue
            
        # --- FUNCIONAMENTO NORMAL ---
        estado = ler_estado_irrigacao_api()
        if estado == "ligado":
            led_irrigacao.on() 
            if ultimo_estado_log != "ligado":
                print("Irrigação (LED): LIGADA (via Dashboard)")
                ultimo_estado_log = "ligado"
        else:
            led_irrigacao.off() 
            if ultimo_estado_log != "desligado":
                print("Irrigação (LED): DESLIGADA (via Dashboard)")
                ultimo_estado_log = "desligado"
                
        lux = ler_luminosidade()
        if lux is not None:
            print(f"Luminosidade: {lux} Lux")
            enviar_dados_api("sensor_luminosidade", lux)
            
        time.sleep(2)

except KeyboardInterrupt:
    print("\nTerminado pelo utilizador.")
finally:
    # Garante que as luzes não ficam acesas quando fechas o script
    led_irrigacao.off() 
    led_emergencia.off()