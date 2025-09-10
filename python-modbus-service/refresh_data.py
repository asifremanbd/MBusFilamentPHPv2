#!/usr/bin/env python3
"""
Quick Data Refresh for Energy Monitor
Generates and sends fresh test data immediately for dashboard refresh
"""

import json
import requests
import random
from datetime import datetime, timezone
from dotenv import load_dotenv
import os

# Load environment variables
load_dotenv()

def generate_fresh_readings():
    """Generate fresh realistic test readings with timestamp variation"""
    
    # Load device configuration
    with open('config.json', 'r') as f:
        config = json.load(f)
    
    readings = []
    
    for device in config:
        device_id = device['device_id']
        
        # Generate realistic values with more variation for fresh data
        base_time = datetime.now(timezone.utc)
        
        for register in device['registers']:
            parameter = register['parameter']
            
            # Generate realistic test values with more variation
            if 'kwh' in parameter.lower() or 'energy' in parameter.lower():
                # Energy values - slowly increasing with random increment
                value = round(random.uniform(15.0, 75.0), 2)
            elif 'power' in parameter.lower() and 'w' in parameter.lower():
                # Power in watts - varying load with wider range
                value = round(random.uniform(25.0, 200.0), 2)
            elif 'current' in parameter.lower():
                # Current in amps - related to power with variation
                value = round(random.uniform(0.2, 3.0), 2)
            elif 'voltage' in parameter.lower():
                # Voltage - relatively stable around 230V with small variation
                value = round(random.uniform(225.0, 235.0), 2)
            else:
                # Default random value
                value = round(random.uniform(5.0, 150.0), 2)
            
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
    
    print(f"🔄 Refreshing dashboard with {len(readings)} new readings...")
    
    success_count = 0
    
    for reading in readings:
        try:
            response = requests.post(
                api_url,
                json=reading,
                headers={'Content-Type': 'application/json'},
                timeout=10
            )
            
            if response.status_code in [200, 201]:
                success_count += 1
                print(f"  ✅ {reading['parameter_type']} = {reading['value']} {reading['unit']}")
            else:
                print(f"  ❌ Error {response.status_code}: {response.text}")
                
        except requests.exceptions.RequestException as e:
            print(f"  ❌ Request error: {e}")
    
    print(f"\n📊 Dashboard refresh complete: {success_count}/{len(readings)} readings updated")
    return success_count == len(readings)

def main():
    print("=== Energy Monitor Dashboard Refresh ===")
    print("Generating fresh data for immediate dashboard update...\n")
    
    try:
        # Generate fresh test readings
        readings = generate_fresh_readings()
        
        # Send to API
        success = send_readings_to_api(readings)
        
        if success:
            print("\n🎉 Dashboard data refreshed successfully!")
            print("💡 Refresh your browser to see the updated values.")
        else:
            print("\n⚠️  Some readings failed to update")
            
    except FileNotFoundError:
        print("❌ config.json file not found")
    except Exception as e:
        print(f"❌ Error: {e}")

if __name__ == "__main__":
    main()