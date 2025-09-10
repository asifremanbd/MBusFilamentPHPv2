#!/usr/bin/env python3
"""
Read Teltonika RUT956 status registers based on official documentation
and search for Modbus TCP Server status registers
"""

import sys
import time
import struct
from pymodbus.client import ModbusTcpClient
from datetime import datetime

def read_teltonika_status():
    """Read Teltonika status registers and search for Modbus server status"""
    
    ip = "192.168.1.1"
    port = 502
    slave_id = 1
    timeout = 15
    
    print(f"=== Teltonika RUT956 Status Reader ===")
    print(f"Target: {ip}:{port}, Slave ID: {slave_id}")
    print("=" * 60)
    
    client = None
    
    try:
        client = ModbusTcpClient(host=ip, port=port, timeout=timeout)
        
        if not client.connect():
            print("❌ Failed to establish TCP connection")
            return False
        
        print("✅ TCP connection established")
        print()
        
        # Read key system status registers from official documentation
        print("=== OFFICIAL TELTONIKA REGISTERS ===")
        
        # System uptime (registers 1-2, 32-bit unsigned integer)
        try:
            result = client.read_holding_registers(address=1, count=2, slave=slave_id)
            if not result.isError():
                uptime_seconds = (result.registers[0] << 16) | result.registers[1]
                hours = uptime_seconds // 3600
                minutes = (uptime_seconds % 3600) // 60
                seconds = uptime_seconds % 60
                print(f"System Uptime (reg 1-2): {uptime_seconds}s = {hours}h {minutes}m {seconds}s")
            else:
                print(f"System Uptime (reg 1-2): ERROR - {result}")
        except Exception as e:
            print(f"System Uptime (reg 1-2): ERROR - {e}")
        
        # Mobile signal strength (registers 3-4, 32-bit integer)
        try:
            result = client.read_holding_registers(address=3, count=2, slave=slave_id)
            if not result.isError():
                signal_strength = struct.unpack('>i', struct.pack('>HH', result.registers[0], result.registers[1]))[0]
                print(f"Mobile Signal Strength (reg 3-4): {signal_strength} dBm")
            else:
                print(f"Mobile Signal Strength (reg 3-4): ERROR - {result}")
        except Exception as e:
            print(f"Mobile Signal Strength (reg 3-4): ERROR - {e}")
        
        # Temperature (registers 5-6, 32-bit integer, 0.1°C)
        try:
            result = client.read_holding_registers(address=5, count=2, slave=slave_id)
            if not result.isError():
                temp_raw = struct.unpack('>i', struct.pack('>HH', result.registers[0], result.registers[1]))[0]
                temperature = temp_raw / 10.0
                print(f"Temperature (reg 5-6): {temperature}°C")
            else:
                print(f"Temperature (reg 5-6): ERROR - {result}")
        except Exception as e:
            print(f"Temperature (reg 5-6): ERROR - {e}")
        
        # Digital input (registers 135-136, 32-bit integer)
        try:
            result = client.read_holding_registers(address=135, count=2, slave=slave_id)
            if not result.isError():
                digital_input = (result.registers[0] << 16) | result.registers[1]
                print(f"Digital Input (reg 135-136): {digital_input}")
            else:
                print(f"Digital Input (reg 135-136): ERROR - {result}")
        except Exception as e:
            print(f"Digital Input (reg 135-136): ERROR - {e}")
        
        # Active SIM card (register 205-206, 16-bit unsigned integer)
        try:
            result = client.read_holding_registers(address=205, count=1, slave=slave_id)
            if not result.isError():
                active_sim = result.registers[0]
                print(f"Active SIM Card (reg 205): {active_sim}")
            else:
                print(f"Active SIM Card (reg 205): ERROR - {result}")
        except Exception as e:
            print(f"Active SIM Card (reg 205): ERROR - {e}")
        
        print("\n=== SEARCHING FOR MODBUS TCP SERVER STATUS ===")
        print("Looking for: Connected clients, Successful requests, Failed requests")
        print()
        
        # Search for Modbus TCP server status in extended ranges
        # These are typically not in the standard device registers
        search_ranges = [
            (600, 700, "Extended Status Range 600-700"),
            (1000, 1200, "High Range 1000-1200"),
            (2000, 2200, "Very High Range 2000-2200"),
            (5000, 5100, "Special Range 5000-5100"),
            (10000, 10100, "Ultra High Range 10000-10100"),
        ]
        
        modbus_status_candidates = []
        
        for start, end, description in search_ranges:
            print(f"Searching {description}...")
            found_in_range = False
            
            for reg_addr in range(start, end, 5):  # Check every 5th register for speed
                try:
                    result = client.read_holding_registers(address=reg_addr, count=1, slave=slave_id)
                    
                    if not result.isError():
                        value = result.registers[0]
                        
                        # Look for values that might be Modbus server status
                        if value == 1:  # Connected clients
                            print(f"  📍 Register {reg_addr}: {value} (possible connected clients)")
                            modbus_status_candidates.append((reg_addr, value, "Connected Clients"))
                            found_in_range = True
                        elif 400 <= value <= 500:  # Successful requests range
                            print(f"  📍 Register {reg_addr}: {value} (possible successful requests)")
                            modbus_status_candidates.append((reg_addr, value, "Successful Requests"))
                            found_in_range = True
                        elif 1000 <= value <= 1200:  # Failed requests range
                            print(f"  📍 Register {reg_addr}: {value} (possible failed requests)")
                            modbus_status_candidates.append((reg_addr, value, "Failed Requests"))
                            found_in_range = True
                    
                    time.sleep(0.01)  # Small delay
                    
                except Exception as e:
                    pass  # Skip errors
            
            if not found_in_range:
                print(f"  No candidates found in {description}")
        
        print("\n=== MODBUS SERVER STATUS CANDIDATES ===")
        if modbus_status_candidates:
            for reg_addr, value, description in modbus_status_candidates:
                print(f"  Register {reg_addr}: {value} ({description})")
        else:
            print("  No Modbus server status registers found")
            print("  Note: Modbus TCP server status may not be exposed via Modbus registers")
            print("  This information might only be available through the web interface")
        
        print("\n=== RECOMMENDATION ===")
        print("For dashboard display, use these confirmed registers:")
        print("  - System Uptime: Registers 1-2 (32-bit)")
        print("  - Mobile Signal: Registers 3-4 (32-bit)")
        print("  - Temperature: Registers 5-6 (32-bit)")
        print("  - Digital Input: Registers 135-136 (32-bit)")
        print("  - Active SIM: Register 205 (16-bit)")
        print()
        print("For Modbus TCP server status (connected clients, requests), you may need to:")
        print("  1. Parse web interface data, or")
        print("  2. Use SNMP if available, or")
        print("  3. Check if there are undocumented registers")
        
        return True
        
    except Exception as e:
        print(f"❌ Error: {e}")
        return False
    finally:
        if client and client.connected:
            client.close()
            print("\nConnection closed")

if __name__ == "__main__":
    success = read_teltonika_status()
    sys.exit(0 if success else 1)