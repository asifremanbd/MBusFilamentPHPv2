#!/usr/bin/env python3
"""
Monitor Teltonika status registers over time to identify which ones represent
uptime, request counters, etc.
"""

import sys
import time
from pymodbus.client import ModbusTcpClient
from datetime import datetime

def monitor_status_registers():
    """Monitor key status registers over time"""
    
    ip = "192.168.1.1"
    port = 502
    slave_id = 1
    timeout = 15
    
    # Key registers that had interesting values
    key_registers = [
        (103, "Register 103"),  # 21103
        (104, "Register 104"),  # 24941  
        (105, "Register 105"),  # 26990
        (106, "Register 106"),  # 26368
        (200, "Register 200"),  # 33619 - System Status
        (205, "Register 205"),  # 1
        (503, "Register 503"),  # 25695
        (504, "Register 504"),  # 14868
        (507, "Register 507"),  # 14582
        (508, "Register 508"),  # 239
        (71, "Register 71"),    # 21077
        (72, "Register 72"),    # 21561
        (73, "Register 73"),    # 13622
    ]
    
    print(f"=== Monitoring Teltonika Status Registers ===")
    print(f"Target: {ip}:{port}, Slave ID: {slave_id}")
    print(f"Monitoring {len(key_registers)} registers every 30 seconds")
    print("Press Ctrl+C to stop")
    print("=" * 80)
    
    client = None
    previous_values = {}
    
    try:
        client = ModbusTcpClient(host=ip, port=port, timeout=timeout)
        
        if not client.connect():
            print("❌ Failed to establish TCP connection")
            return False
        
        print("✅ TCP connection established")
        print()
        
        # Print header
        print(f"{'Time':<20} {'Register':<12} {'Value':<10} {'Change':<10} {'Description'}")
        print("-" * 80)
        
        cycle = 0
        while True:
            cycle += 1
            current_time = datetime.now().strftime("%H:%M:%S")
            
            for reg_addr, description in key_registers:
                try:
                    result = client.read_holding_registers(address=reg_addr, count=1, slave=slave_id)
                    
                    if not result.isError():
                        current_value = result.registers[0]
                        
                        # Calculate change from previous reading
                        change = ""
                        if reg_addr in previous_values:
                            diff = current_value - previous_values[reg_addr]
                            if diff != 0:
                                change = f"({diff:+d})"
                        
                        # Print the reading
                        print(f"{current_time:<20} {reg_addr:<12} {current_value:<10} {change:<10} {description}")
                        
                        previous_values[reg_addr] = current_value
                    
                except Exception as e:
                    print(f"{current_time:<20} {reg_addr:<12} ERROR     {str(e)[:20]}")
            
            print(f"\n--- Cycle {cycle} completed at {current_time} ---")
            
            # Look for patterns after a few cycles
            if cycle >= 3:
                print("\nAnalysis:")
                for reg_addr, description in key_registers:
                    if reg_addr in previous_values:
                        value = previous_values[reg_addr]
                        if value > 50000:  # Large values might be uptime in seconds
                            hours = value // 3600
                            minutes = (value % 3600) // 60
                            seconds = value % 60
                            print(f"  {description} ({reg_addr}): {value} -> {hours}h {minutes}m {seconds}s (possible uptime)")
                        elif 100 < value < 10000:  # Medium values might be counters
                            print(f"  {description} ({reg_addr}): {value} (possible counter)")
                        elif value <= 10:  # Small values might be status/client count
                            print(f"  {description} ({reg_addr}): {value} (possible status/count)")
            
            print("\nWaiting 30 seconds for next reading...")
            print("=" * 80)
            time.sleep(30)
            
    except KeyboardInterrupt:
        print("\n\nMonitoring stopped by user")
        return True
    except Exception as e:
        print(f"❌ Error: {e}")
        return False
    finally:
        if client and client.connected:
            client.close()
            print("Connection closed")

if __name__ == "__main__":
    success = monitor_status_registers()
    sys.exit(0 if success else 1)