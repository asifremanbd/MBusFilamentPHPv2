#!/usr/bin/env python3
"""
Identify which registers contain the Teltonika status information
Based on current known values:
- Status: Up
- Uptime: 22h 34m 36s = ~81,276 seconds
- Connected clients: 1
- Time since last request: 0h 0m 0s = 0 seconds
- Successful requests: 418
- Failed requests: 1078
"""

import sys
import time
from pymodbus.client import ModbusTcpClient

def identify_status_registers():
    """Identify registers that match known status values"""
    
    ip = "192.168.1.1"
    port = 502
    slave_id = 1
    timeout = 15
    
    # Expected values based on current status
    expected_uptime_seconds = 22 * 3600 + 34 * 60 + 36  # ~81,276 seconds
    expected_connected_clients = 1
    expected_successful_requests = 418
    expected_failed_requests = 1078
    expected_time_since_last = 0  # 0 seconds
    
    print(f"=== Identifying Teltonika Status Registers ===")
    print(f"Looking for these values:")
    print(f"  Uptime: ~{expected_uptime_seconds} seconds")
    print(f"  Connected clients: {expected_connected_clients}")
    print(f"  Successful requests: {expected_successful_requests}")
    print(f"  Failed requests: {expected_failed_requests}")
    print(f"  Time since last request: {expected_time_since_last}")
    print("=" * 60)
    
    client = None
    
    try:
        client = ModbusTcpClient(host=ip, port=port, timeout=timeout)
        
        if not client.connect():
            print("❌ Failed to establish TCP connection")
            return False
        
        print("✅ TCP connection established")
        print()
        
        # Test all the registers we found earlier
        test_registers = [
            # From our previous discovery
            103, 104, 105, 106, 200, 205, 503, 504, 507, 508, 71, 72, 73,
            # Additional ranges that might contain status
            110, 111, 112, 113, 114, 115, 116, 117, 118, 119, 120,
            203, 204, 206, 207, 208, 209, 210,
            510, 511, 512, 513, 514, 515, 516, 517, 518, 519, 520,
            # Try some other common ranges
            74, 75, 76, 77, 78, 79, 80,
        ]
        
        matches = []
        
        print("Reading all test registers...")
        for reg_addr in test_registers:
            try:
                result = client.read_holding_registers(address=reg_addr, count=1, slave=slave_id)
                
                if not result.isError():
                    value = result.registers[0]
                    
                    # Check for matches with expected values (with some tolerance)
                    match_type = None
                    
                    if abs(value - expected_uptime_seconds) < 60:  # Within 1 minute
                        match_type = "UPTIME (seconds)"
                    elif value == expected_connected_clients:
                        match_type = "CONNECTED CLIENTS"
                    elif value == expected_successful_requests:
                        match_type = "SUCCESSFUL REQUESTS"
                    elif value == expected_failed_requests:
                        match_type = "FAILED REQUESTS"
                    elif value == expected_time_since_last:
                        match_type = "TIME SINCE LAST REQUEST"
                    elif value == 1:  # Status "Up" might be represented as 1
                        match_type = "STATUS (Up=1)"
                    
                    if match_type:
                        print(f"  🎯 Register {reg_addr}: {value} -> {match_type}")
                        matches.append((reg_addr, value, match_type))
                    else:
                        print(f"     Register {reg_addr}: {value}")
                
                time.sleep(0.05)  # Small delay
                
            except Exception as e:
                pass  # Skip errors
        
        print("\n" + "=" * 60)
        print("MATCHES FOUND:")
        if matches:
            for reg_addr, value, match_type in matches:
                print(f"  Register {reg_addr}: {value} ({match_type})")
        else:
            print("  No exact matches found")
        
        # Also check for 32-bit values (uptime might be split across 2 registers)
        print("\nChecking for 32-bit uptime values...")
        for reg_addr in [103, 104, 105, 106, 503, 504, 507]:
            try:
                result = client.read_holding_registers(address=reg_addr, count=2, slave=slave_id)
                if not result.isError():
                    # Combine two 16-bit registers into 32-bit value
                    value_32bit = (result.registers[0] << 16) | result.registers[1]
                    if abs(value_32bit - expected_uptime_seconds) < 60:
                        print(f"  🎯 32-bit Register {reg_addr}-{reg_addr+1}: {value_32bit} -> UPTIME (32-bit)")
                        matches.append((f"{reg_addr}-{reg_addr+1}", value_32bit, "UPTIME (32-bit)"))
            except:
                pass
        
        return len(matches) > 0
        
    except Exception as e:
        print(f"❌ Error: {e}")
        return False
    finally:
        if client and client.connected:
            client.close()
            print("\nConnection closed")

if __name__ == "__main__":
    success = identify_status_registers()
    sys.exit(0 if success else 1)