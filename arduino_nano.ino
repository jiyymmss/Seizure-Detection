#include <Wire.h>
#include "MAX30105.h"
#include "heartRate.h"
#include <ClosedCube_MAX30205.h>
#include <MPU6050.h>
#include <U8g2lib.h>
#include <math.h>
#include <SoftwareSerial.h>
#include <TinyGPS++.h>

// === Devices ===
MAX30105 particleSensor;
ClosedCube_MAX30205 tempSensor;
MPU6050 mpu;
U8G2_SSD1306_128X32_UNIVISION_F_HW_I2C u8g2(U8G2_R0, U8X8_PIN_NONE);

// SoftwareSerial: ESP32-C3 RX = 4 (connected to Arduino Nano TX)
SoftwareSerial gpsSerial(4, -1); // RX, TX not used
TinyGPSPlus gps;

// === Heart Rate Variables ===
const byte RATE_SIZE = 4;
byte rates[RATE_SIZE];
byte rateSpot = 0;
long lastBeat = 0;
float beatsPerMinute;
int beatAvg;

// === Breathing Rate Variables ===
float irSmooth = 0;
const float alpha = 0.05;            // smoothing factor
long prevIR = 0;
bool breathRising = false;
unsigned long lastBreathTime = 0;
int breathCount = 0;
int breathsPerMinute = 0;
const unsigned long MIN_BREATH_INTERVAL = 2000; // 2 sec minimum between breaths
unsigned long breathWindowStart = 0;

// === Motion Variables ===
unsigned long lastTickTime = 0;
int ticksPerSecond = 0;
int tickCount = 0;

// === Timing Variables ===
unsigned long lastLoopTime = 0;
const unsigned long loopInterval = 20; // 50Hz
unsigned long lastDisplay = 0;
unsigned long lastTempRead = 0;
float bodyTemp = 0;

void setup() {
  Serial.begin(9600);
  Wire.begin();
  gpsSerial.begin(9600);

  u8g2.begin();
  u8g2.setBusClock(400000);

  // Initialize sensors
  if (!particleSensor.begin(Wire, I2C_SPEED_STANDARD)) {
    Serial.println("MAX30102 not found!");
    while (1);
  }
  particleSensor.setup();
  particleSensor.setPulseAmplitudeRed(0x0A);
  particleSensor.setPulseAmplitudeIR(0x0A);

  tempSensor.begin(0x4C);
  mpu.initialize();

  Serial.println("Setup complete");
}

void loop() {
  // --- GPS Read ---
  while (gpsSerial.available() > 0) {
    gps.encode(gpsSerial.read());
  }

  unsigned long currentMillis = millis();

  // --- MAX30102 BPM + Breathing Polling ---
  if (currentMillis - lastLoopTime >= loopInterval) {
    lastLoopTime = currentMillis;

    long irValue = particleSensor.getIR();

    // --- Heart Beat ---
    if (checkForBeat(irValue)) {
      long delta = currentMillis - lastBeat;
      lastBeat = currentMillis;
      beatsPerMinute = 60 / (delta / 1000.0);

      if (beatsPerMinute < 255 && beatsPerMinute > 20) {
        rates[rateSpot++] = (byte)beatsPerMinute;
        rateSpot %= RATE_SIZE;
        beatAvg = 0;
        for (byte x = 0; x < RATE_SIZE; x++) beatAvg += rates[x];
        beatAvg /= RATE_SIZE;
      }
    }

    // --- Breathing Detection ---
    static float irFiltered = 0;
    static float irPrev = 0;
    static bool breathRising = false;
    static unsigned long lastBreathTime = 0;
    static int breathCount = 0;
    static unsigned long breathWindowStart = 0;
    const float alphaLPF = 0.01;             
    const unsigned long BREATH_WINDOW = 15000; // 15s window

    irFiltered = alphaLPF * irValue + (1 - alphaLPF) * irFiltered;

    if (irFiltered > irPrev && !breathRising && (millis() - lastBreathTime > MIN_BREATH_INTERVAL)) {
        breathRising = true;
    }
    if (irFiltered < irPrev && breathRising) {
        breathRising = false;
        breathCount++;
        lastBreathTime = millis();
    }
    irPrev = irFiltered;

    if (millis() - breathWindowStart >= BREATH_WINDOW) {
        breathsPerMinute = (int)((float)breathCount * 60000.0 / BREATH_WINDOW);
        breathCount = 0;
        breathWindowStart = millis();
    }

    // --- MPU6050 ---
    int16_t ax, ay, az;
    mpu.getAcceleration(&ax, &ay, &az);
    float accel = sqrt((float)ax * ax + (float)ay * ay + (float)az * az);
    if (accel > 18000) tickCount++;

    if (currentMillis - lastTickTime >= 1000) {
      ticksPerSecond = tickCount;
      tickCount = 0;
      lastTickTime = currentMillis;
    }
  }

  // --- MAX30205 Temperature Polling (every 2 sec) ---
  if (currentMillis - lastTempRead >= 2000) {
    lastTempRead = currentMillis;
    bodyTemp = tempSensor.readTemperature();
  }

  // --- OLED Update (every 1 sec) ---
  if (currentMillis - lastDisplay >= 1000) {
    lastDisplay = currentMillis;
    u8g2.clearBuffer();

    // BPM + Breathing on same line
    char bpmStr[30];
    sprintf(bpmStr, "BPM:%d B/MIN:%d", (beatAvg > 0 ? beatAvg : 0), breathsPerMinute);
    u8g2.setFont(u8g2_font_6x10_tf);
    u8g2.setCursor((128 - u8g2.getStrWidth(bpmStr)) / 2, 9);
    u8g2.print(bpmStr);

    // GPS Time (UTC+8)
    char timeStr[10];
    if (gps.time.isValid()) {
        int hour = (gps.time.hour() + 8) % 24;
        int minute = gps.time.minute();
        sprintf(timeStr, "%02d:%02d", hour, minute);
    } else {
        sprintf(timeStr, "--:--");
    }
    u8g2.setFont(u8g2_font_9x15_tn);
    u8g2.setCursor((128 - u8g2.getStrWidth(timeStr)) / 2, 20);
    u8g2.print(timeStr);

    // Temp + Ticks
    char bottomStr[30];
    sprintf(bottomStr, "Temp:%dC Seiz:%d", (int)bodyTemp, ticksPerSecond);
    u8g2.setFont(u8g2_font_6x10_tf);
    u8g2.setCursor((128 - u8g2.getStrWidth(bottomStr)) / 2, 30);
    u8g2.print(bottomStr);

    u8g2.sendBuffer();

    // Serial output
    Serial.print(beatAvg); Serial.print(",");
    Serial.print(breathsPerMinute); Serial.print(",");
    Serial.print(ticksPerSecond); Serial.print(",");
    Serial.print(bodyTemp, 2); Serial.print(",");
    Serial.print(gps.location.lat(), 6); Serial.print(",");
    Serial.println(gps.location.lng(), 6);
  }
}
