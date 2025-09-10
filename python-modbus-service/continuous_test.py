#!/usr/bin/env python3
"""
Continuous Test Poller for Energy Monitor
Generates and sends test data every 30 seconds to simulate real Modbus polling
"""

import time
import json
import requests
import random
from datetime import datetime, timezone
from dotenv import load_dotenv
import os

# Load environment variables
load_dotenv()

def generate_test_readings():
    """Generate realistic test readings for all configured devices"""
    
    # Load device configuration
    with open('config.json', 'r') as f:
        config = json.load(f)
    
    readings = []
    
    for device in config:
        device_id = device['device_id']
        
        # Generate realistic values with some variation
        base_time = datetime.now(timezone.utc)
        
        for register in device['registers']:
            parameter = register['parameter']
            
            # Generate realistic test values based on parameter type
            if 'kwh' in parameter.lower() or 'energy' in parameter.lower():
                # Energy values - slowly increasing
                value = round(random.uniform(20.0, 50.0), 2)
            elif 'power' in parameter.lower() and 'w' in parameter.lower():
                # Power in watts - varying load
                value = round(random.uniform(50.0, 150.0), 2)
            elif 'current' in parameter.lower():
                # Current in amps - related to power
                value = round(random.uniform(0.5, 2.0), 2)
            elif 'voltage' in parameter.lower():
                # Voltage - relatively stable around 230V
                value = round(random.uniform(220.0, 240.0), 2)
            else:
                # Default random value
                value = round(random.uniform(10.0, 100.0), 2)
            
            reading = {
                'device_id': device_id,
                'parameter_type': parameter,
                'value': value,
                'unit': register.get('unit', ''),
                'timestamp': base_time.isoformat(),
                'quality': 'good'
            }
            
            readings.append(reading)
    
    return readings

def send_readings_to_api(readings):
    """Send readings to Laravel API"""
    api_url = os.getenv('LARAVEL_API_URL', 'http://127.0.0.1:8000/api/parameter-readings')
    
    print(f"[{datetime.now().strftime('%H:%M:%S')}] Sending {len(readings)} test readings...")
    
    success_count = 0
    
    for reading in readings:
        try:
            print(f"  → Sending to {api_url}: {reading}")
            response = requests.post(
                api_url,
                json=reading,
                headers={'Content-Type': 'application/json'},
                timeout=10
            )
            
            print(f"  ← Response {response.status_code}: {response.text[:100]}...")
            
            if response.status_code in [200, 201]:
                success_count += 1
                print(f"  ✓ {reading['parameter_type']} = {reading['value']} {reading['unit']}")
            else:
                print(f"  ✗ Error {response.status_code}: {response.text}")
                
        except requests.exceptions.RequestException as e:
            print(f"  ✗ Request error: {e}")
    
    print(f"  Results: {success_count}/{len(readings)} readings sent successfully\n")
    return success_count == len(readings)

def main():
    print("=== Continuous Energy Monitor Test Poller ===")
    print("Generating test readings every 30 minutes...")
    print("Press Ctrl+C to stop\n")
    
    try:
        while True:
            try:
                # Generate test readings
                readings = generate_test_readings()
                
                # Send to API
                send_readings_to_api(readings)
                
                # Wait 30 minutes before next cycle
                time.sleep(1800)  # 30 minutes = 1800 seconds
                
            except FileNotFoundError:
                print("❌ config.json file not found")
                break
            except Exception as e:
                print(f"❌ Error in polling cycle: {e}")
                print("Retrying in 30 minutes...\n")
                time.sleep(1800)  # 30 minutes = 1800 seconds
                
    except KeyboardInterrupt:
        print("\n🛑 Continuous test poller stopped by user")
    except Exception as e:
        print(f"\n❌ Fatal error: {e}")

if __name__ == "__main__":
    main()