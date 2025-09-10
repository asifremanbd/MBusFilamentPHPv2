#!/usr/bin/env python3
"""
Search for request counter registers (418 successful, 1078 failed)
"""

import sys
import time
from pymodbus.client import ModbusTcpClient

def find_request_counters():
    """Search for registers containing request counters"""
    
    ip = "192.168.1.1"
    port = 502
    slave_id = 1
    timeout = 15
    
    expected_successful = 418
    expected_failed = 1078
    
    print(f"=== Searching for Request Counter Registers ===")
    print(f"Looking for:")
    print(f"  Successful requests: {expected_successful}")
    print(f"  Failed requests: {expected_failed}")
    print("=" * 50)
    
    client = None
    
    try:
        client = ModbusTcpClient(host=ip, port=port, timeout=timeout)
        
        if not client.connect():
            print("❌ Failed to establish TCP connection")
            return False
        
        print("✅ TCP connection established")
        print()
        
        # Search broader ranges for counters
        search_ranges = [
            (1, 100),      # Low range
            (100, 300),    # Medium range  
            (300, 600),    # Higher range
            (1000, 1100),  # High range
            (2000, 2100),  # Very high range
        ]
        
        matches = []
        
        for start, end in search_ranges:
            print(f"Searching range {start}-{end}...")
            
            for reg_addr in range(start, end):
                try:
                    result = client.read_holding_registers(address=reg_addr, count=1, slave=slave_id)
                    
                    if not result.isError():
                        value = result.registers[0]
                        
                        # Check for exact matches or close values
                        if value == expected_successful:
                            print(f"  🎯 Register {reg_addr}: {value} -> SUCCESSFUL REQUESTS (exact match)")
                            matches.append((reg_addr, value, "SUCCESSFUL REQUESTS"))
                        elif value == expected_failed:
                            print(f"  🎯 Register {reg_addr}: {value} -> FAILED REQUESTS (exact match)")
                            matches.append((reg_addr, value, "FAILED REQUESTS"))
                        elif abs(value - expected_successful) <= 5:  # Close to successful count
                            print(f"  📍 Register {reg_addr}: {value} -> POSSIBLE SUCCESSFUL REQUESTS (close)")
                            matches.append((reg_addr, value, "POSSIBLE SUCCESSFUL REQUESTS"))
                        elif abs(value - expected_failed) <= 10:  # Close to failed count
                            print(f"  📍 Register {reg_addr}: {value} -> POSSIBLE FAILED REQUESTS (close)")
                            matches.append((reg_addr, value, "POSSIBLE FAILED REQUESTS"))
                        elif 400 <= value <= 500:  # In range of successful requests
                            print(f"     Register {reg_addr}: {value} (in successful range)")
                        elif 1000 <= value <= 1100:  # In range of failed requests
                            print(f"     Register {reg_addr}: {value} (in failed range)")
                    
                    time.sleep(0.02)  # Small delay
                    
                except Exception as e:
                    pass  # Skip errors
        
        print("\n" + "=" * 50)
        print("SUMMARY OF MATCHES:")
        if matches:
            for reg_addr, value, match_type in matches:
                print(f"  Register {reg_addr}: {value} ({match_type})")
        else:
            print("  No matches found in searched ranges")
        
        # Also try reading some of the high-value registers we found earlier as 32-bit
        print("\nChecking high-value registers as potential counters...")
        high_value_regs = [103, 104, 105, 106, 503, 504, 507, 71, 72, 73]
        
        for reg_addr in high_value_regs:
            try:
                result = client.read_holding_registers(address=reg_addr, count=1, slave=slave_id)
                if not result.isError():
                    value = result.registers[0]
                    print(f"  Register {reg_addr}: {value}")
                    
                    # Check if this could be a combined counter or encoded value
                    if value > 10000:
                        # Try to see if it contains our values as parts
                        high_part = value >> 8  # Upper 8 bits
                        low_part = value & 0xFF  # Lower 8 bits
                        
                        if high_part == expected_successful or low_part == expected_successful:
                            print(f"    -> Might contain successful requests: high={high_part}, low={low_part}")
                        if high_part == expected_failed or low_part == expected_failed:
                            print(f"    -> Might contain failed requests: high={high_part}, low={low_part}")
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
    success = find_request_counters()
    sys.exit(0 if success else 1)