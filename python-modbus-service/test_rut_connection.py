#!/usr/bin/env python3
"""
Test script to verify connection to RUT device using actual configured registers
"""

import sys
import time
import json
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusException, ConnectionException

def test_rut_connection():
    """Test connection to RUT device using configured registers"""
    
    # Load configuration
    with open('config.json', 'r') as f:
        devices = json.load(f)
    
    # Find RUT device (device_id 1)
    rut_device = None
    for device in devices:
        if device['device_id'] == 1:
            rut_device = device
            break
    
    if not rut_device:
        print("❌ RUT device (device_id 1) not found in config.json")
        return False
    
    ip = rut_device['ip']
    port = rut_device['port']
    slave_id = rut_device['slave_id']
    timeout = rut_device['timeout']
    
    print(f"Testing connection to RUT device at {ip}:{port}")
    print(f"Slave ID: {slave_id}, Timeout: {timeout}s")
    print("-" * 60)
    
    client = None
    
    try:
        # Create Modbus TCP client
        client = ModbusTcpClient(host=ip, port=port, timeout=timeout)
        
        # Attempt connection
        print("Attempting to connect...")
        if not client.connect():
            print("❌ Failed to establish TCP connection")
            return False
        
        print("✅ TCP connection established")
        print()
        
        successful_reads = 0
        total_registers = len(rut_device['registers'])
        
        # Test each configured register
        for register in rut_device['registers']:
            address = register['address']
            parameter = register['parameter']
            data_type = register['data_type']
            unit = register['unit']
            description = register['description']
            
            try:
                print(f"Testing register {address} ({parameter})...")
                print(f"  Type: {data_type}, Unit: {unit}")
                print(f"  Description: {description}")
                
                # Read holding register (most common for RUT devices)
                result = client.read_holding_registers(address=address, count=1, slave=slave_id)
                
                if result.isError():
                    print(f"  ❌ Error: {result}")
                else:
                    value = result.registers[0] if result.registers else 0
                    scaled_value = value * register.get('scale', 1.0)
                    print(f"  ✅ Raw value: {value}, Scaled: {scaled_value} {unit}")
                    successful_reads += 1
                
                print()
                
                # Small delay between reads
                time.sleep(0.2)
                
            except ModbusException as e:
                print(f"  ❌ Modbus error: {e}")
                print()
            except Exception as e:
                print(f"  ❌ Unexpected error: {e}")
                print()
        
        print("-" * 60)
        print(f"Connection test completed: {successful_reads}/{total_registers} registers read successfully")
        
        if successful_reads > 0:
            print("✅ RUT device is responding to Modbus requests")
            
            # Test a few more common RUT registers that might not be in config
            print("\nTesting additional common RUT registers...")
            additional_tests = [
                (1, "Digital Input 1"),
                (2, "Digital Input 2"), 
                (64, "GSM Signal Strength"),
                (200, "System Status")
            ]
            
            for addr, desc in additional_tests:
                try:
                    result = client.read_holding_registers(address=addr, count=1, slave=slave_id)
                    if not result.isError():
                        print(f"  ✅ Register {addr} ({desc}): {result.registers[0]}")
                    else:
                        print(f"  ❌ Register {addr} ({desc}): {result}")
                except:
                    print(f"  ❌ Register {addr} ({desc}): Connection error")
            
            return True
        else:
            print("❌ No registers could be read - check device configuration")
            return False
            
    except ConnectionException as e:
        print(f"❌ Connection error: {e}")
        return False
    except Exception as e:
        print(f"❌ Unexpected error: {e}")
        return False
    finally:
        if client and client.connected:
            client.close()
            print("\nConnection closed")

if __name__ == "__main__":
    success = test_rut_connection()
    sys.exit(0 if success else 1)