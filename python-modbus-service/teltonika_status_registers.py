#!/usr/bin/env python3
"""
Test script to discover Teltonika RUT956 status registers
Based on: https://wiki.teltonika-networks.com/view/RUT956_Modbus
"""

import sys
import time
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusException, ConnectionException

def test_teltonika_status_registers():
    """Test Teltonika RUT956 status registers"""
    
    ip = "192.168.1.1"
    port = 502
    slave_id = 1
    timeout = 15
    
    print(f"=== Teltonika RUT956 Status Register Discovery ===")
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
        
        # Test various register ranges that might contain status info
        register_ranges = [
            # System status registers
            (100, 120, "System Status Range 100-120"),
            (200, 220, "System Status Range 200-220"),
            (300, 320, "System Status Range 300-320"),
            (400, 420, "System Status Range 400-420"),
            (500, 520, "System Status Range 500-520"),
            
            # Network/Modbus status registers
            (1000, 1020, "Network Status Range 1000-1020"),
            (2000, 2020, "Modbus Status Range 2000-2020"),
            (3000, 3020, "Connection Status Range 3000-3020"),
            
            # Common Teltonika ranges
            (40001, 40020, "Holding Registers 40001-40020"),
            (30001, 30020, "Input Registers 30001-30020"),
            
            # Device info registers
            (64, 80, "Device Info Range 64-80"),
            (128, 150, "Extended Info Range 128-150"),
        ]
        
        successful_registers = []
        
        for start_addr, end_addr, description in register_ranges:
            print(f"Testing {description}...")
            
            for addr in range(start_addr, min(start_addr + 10, end_addr + 1)):
                try:
                    if start_addr >= 40001:
                        # Holding registers
                        result = client.read_holding_registers(address=addr, count=1, slave=slave_id)
                    elif start_addr >= 30001:
                        # Input registers  
                        result = client.read_input_registers(address=addr, count=1, slave=slave_id)
                    else:
                        # Default to holding registers
                        result = client.read_holding_registers(address=addr, count=1, slave=slave_id)
                    
                    if not result.isError():
                        value = result.registers[0] if hasattr(result, 'registers') else result.bits[0]
                        print(f"  ✅ Register {addr}: {value}")
                        successful_registers.append((addr, value))
                    
                    time.sleep(0.05)  # Small delay
                    
                except Exception as e:
                    # Don't print errors for cleaner output
                    pass
            
            print()
        
        print("=" * 60)
        print("Summary of all working registers:")
        if successful_registers:
            for addr, value in successful_registers:
                print(f"  Register {addr}: {value}")
                
            # Look for patterns that might indicate status info
            print("\nPotential status indicators:")
            for addr, value in successful_registers:
                if value > 1000000:  # Might be uptime in seconds/milliseconds
                    print(f"  Register {addr}: {value} (possible uptime)")
                elif 0 < value < 1000:  # Might be counters
                    print(f"  Register {addr}: {value} (possible counter)")
                elif value == 0 or value == 1:  # Might be status flags
                    print(f"  Register {addr}: {value} (possible status flag)")
        else:
            print("  No working registers found")
        
        return len(successful_registers) > 0
        
    except Exception as e:
        print(f"❌ Error: {e}")
        return False
    finally:
        if client and client.connected:
            client.close()
            print("\nConnection closed")

if __name__ == "__main__":
    success = test_teltonika_status_registers()
    sys.exit(0 if success else 1)