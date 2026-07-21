# 🌿 IoT Smart Greenhouse Automation (Estufa Inteligente)

A full-stack IoT automation system designed to monitor and control a smart greenhouse environment. This project integrates embedded systems (ESP32), edge computing (Raspberry Pi), and a secure web dashboard (PHP/JS) to provide real-time telemetry, automated climate control, and physical/web-based emergency overrides.

## 🚀 Key Features
*   **Real-Time Telemetry:** Monitors temperature, humidity, and luminosity via hardware sensors, updating the dashboard silently using asynchronous JavaScript (Fetch API).
*   **Automated Climate Rules:** The backend engine automatically triggers actuators (Thermal Light, Irrigation) based on critical environmental thresholds.
*   **Dual-Emergency Protocols:** System can be completely halted either via a physical lever (Raspberry Pi GPIO) or a Web Dashboard override.
*   **Weather API Integration:** Pulls real-time 5-day weather forecasts from the IPMA (Portuguese Institute for Sea and Atmosphere) API.
*   **Live Video Surveillance:** Real-time webcam feed integration for remote visual monitoring.

## 🛠️ Architecture & Tech Stack
*   **Backend:** PHP 8, File-based State API (Zero-dependency database simulation).
*   **Frontend:** HTML5, CSS3, Bootstrap 5, Chart.js (Data visualization).
*   **Edge Computing (Raspberry Pi):** Python, `gpiozero`, OpenCV, I2C/SMBus.
*   **Embedded Systems (ESP32):** C++, `WiFi.h`, `DHT.h`, NTP Time Sync.

## 🛡️ Security & Defensive Engineering Highlights
Designed with a "Secure by Design" mindset, this project implements several application security controls:
*   **Path Traversal Prevention:** Strict input sanitization using `basename()` on all API endpoints to prevent malicious directory navigation.
*   **Brute-Force Mitigation:** Custom login throttling mechanism (locks account for 1 minute after 5 failed attempts) to prevent dictionary attacks.
*   **Authentication & Session Management:**
    *   Implementation of signed **JWT (JSON Web Tokens)** for stateless access verification.
    *   Session hardening using `cookie_httponly` and `cookie_secure` flags to mitigate Cross-Site Scripting (XSS).
    *   Passwords securely hashed using `Bcrypt`.
*   **Least Privilege:** Directory creation strictly enforced with `0755` permissions (avoiding insecure `0777` defaults).
*   **Role-Based Access Control (RBAC):** Strict separation of duties between `admin`, `operador`, and `visitante` roles.

## 📂 Project Structure

```text
├── api/                       # Core PHP API for State & File Management
│   ├── api.php                # Main endpoint for hardware telemetry (POST)
│   └── files/                 # File-based database (Logs, Values, States)
├── arduino/
│   └── estufa_esp/            # C++ firmware for ESP32 (Actuator & DHT22 control)
├── rapsberry_pi/
│   └── main.py                # Python script for GPIO, Camera, and I2C sensors
├── imagens/                   # UI Assets and background patterns
├── imagens_capturadas/        # Storage for incoming WebCam feeds
├── dashboard.php              # Main control panel UI
├── estatisticas.php           # Data visualization and historical charts
├── historico.php              # System logs and telemetry history
├── index.php                  # Secure authentication gateway
├── ipma.js                    # External API integration for weather forecasting
└── users.php                  # Hashes and Role definitions
