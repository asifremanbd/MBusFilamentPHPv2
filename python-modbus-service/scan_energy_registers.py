#!/usr/bin/env python3
"""
Scan Teltonika RUT956 for energy monitoring registers
Finds voltage and current registers by scanning common address ranges
"""

import os
import struct
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusException, ConnectionException
from dotenv import load_dotenv

load_dotenv()

class EnergyRegisterScanner:
    def __init__(self):
        self.host = os.getenv('MODBUS_HOST', '192.168.1.1')
        self.port = int(os.getenv('MODBUS_PORT', '502'))
        self.unit_id = int(os.getenv('MODBUS_UNIT_ID', '1'))
        self.timeout_s = 3.0
        
        # Known working registers
        self.known_working = [1153, 1155]
        
        # Common energy register ranges for Teltonika devices
        self.register_ranges = [
            (1150, 1170),  # Around our working registers
            (1100, 1200),  # Extended range
            (1000, 1100),  # Lower range
            (1200, 1300),  # Higher range
        ]
    
    def decode_float_word_swapped(self, word1: int, word2: int) -> float:
        """Decode using word-swapped format (confirmed working)"""
        word_swapped_bytes = struct.pack('>HH', word2, word1)
        return struct.unpack('>f', word_swapped_bytes)[0]
    
    def is_reasonable_voltage(self, value: float) -> bool:
        """Check if value could be voltage (100-300V range)"""
        return isinstance(value, (int, float)) and 100 <= value <= 300 and value == value
    
    def is_reasonable_current(self, value: float) -> bool:
        """Check if value could be current (0-100A range)"""
        return isinstance(value, (int, float)) and 0 <= value <= 100 and value == value
    
    def is_reasonable_power(self, value: float) -> bool:
        """Check if value could be power (0-10000W range)"""
        return isinstance(value, (int, float)) and 0 <= value <= 10000 and value == value
    
    def is_reasonable_energy(self, value: float) -> bool:
        """Check if value could be energy (0-100000 kWh range)"""
        return isinstance(value, (int, float)) and 0 <= value <= 100000 and value == value
    
    def scan_register(self, client: ModbusTcpClient, address: int):
        """Scan a single register and analyze the value"""
        try:
            result = client.read_input_registers(
                address=address,
                count=2,
                slave=self.unit_id
            )
            
            if result.isError():
                return None
            
            if len(result.registers) != 2:
                return None
            
            word1, word2 = result.registers
            value = self.decode_float_word_swapped(word1, word2)
            
            # Classify the value
            classifications = []
            if self.is_reasonable_voltage(value):
                classifications.append("VOLTAGE")
            if self.is_reasonable_current(value):
                classifications.append("CURRENT")
            if self.is_reasonable_power(value):
                classifications.append("POWER")
            if self.is_reasonable_energy(value):
                classifications.append("ENERGY")
            
            return {
                'address': address,
                'raw_words': [word1, word2],
                'value': value,
                'classifications': classifications
            }
            
        except Exception:
            return None
    
    def scan_ranges(self):
        """Scan all register ranges for energy data"""
        print("=" * 70)
        print("TELTONIKA RUT956 ENERGY REGISTER SCANNER")
        print("=" * 70)
        print(f"Host: {self.host}:{self.port}")
        print(f"Unit ID: {self.unit_id}")
        print(f"Using word-swapped decoding (confirmed working)")
        print()
        
        client = None
        found_registers = []
        
        try:
            client = ModbusTcpClient(host=self.host, port=self.port, timeout=self.timeout_s)
            
            if not client.connect():
                print("❌ TCP connection failed")
                return []
            
            print("✅ TCP connection established")
            print()
            
            # Scan each range
            for start, end in self.register_ranges:
                print(f"Scanning range {start}-{end}...")
                range_found = []
                
                for addr in range(start, end + 1):
                    result = self.scan_register(client, addr)
                    if result:
                        found_registers.append(result)
                        range_found.append(result)
                        
                        classifications_str = ", ".join(result['classifications']) if result['classifications'] else "UNKNOWN"
                        print(f"  {addr:4d}: {result['value']:8.3f} [{classifications_str}]")
                
                if range_found:
                    print(f"  Found {len(range_found)} registers in this range")
                else:
                    print(f"  No readable registers in this range")
                print()
            
            # Summarize findings
            print("=" * 70)
            print("SUMMARY OF FINDINGS")
            print("=" * 70)
            
            voltage_candidates = [r for r in found_registers if "VOLTAGE" in r['classifications']]
            current_candidates = [r for r in found_registers if "CURRENT" in r['classifications']]
            power_candidates = [r for r in found_registers if "POWER" in r['classifications']]
            energy_candidates = [r for r in found_registers if "ENERGY" in r['classifications']]
            
            print(f"Voltage candidates ({len(voltage_candidates)}):")
            for reg in voltage_candidates:
                print(f"  Register {reg['address']}: {reg['value']:.3f} V")
            
            print(f"\nCurrent candidates ({len(current_candidates)}):")
            for reg in current_candidates:
                print(f"  Register {reg['address']}: {reg['value']:.3f} A")
            
            print(f"\nPower candidates ({len(power_candidates)}):")
            for reg in power_candidates:
                print(f"  Register {reg['address']}: {reg['value']:.3f} W")
            
            print(f"\nEnergy candidates ({len(energy_candidates)}):")
            for reg in energy_candidates:
                print(f"  Register {reg['address']}: {reg['value']:.3f} kWh")
            
            # Recommendations
            print("\n" + "=" * 70)
            print("RECOMMENDATIONS")
            print("=" * 70)
            
            if voltage_candidates:
                best_voltage = voltage_candidates[0]
                print(f"✅ Use register {best_voltage['address']} for voltage_l1_n")
            else:
                print("❌ No voltage registers found - check RUT956 energy monitoring config")
            
            if current_candidates:
                best_current = current_candidates[0]
                print(f"✅ Use register {best_current['address']} for current_l1")
            else:
                print("❌ No current registers found - check RUT956 energy monitoring config")
            
            print(f"✅ Keep register 1153 for total_kwh (working: {277.261} kWh)")
            print(f"✅ Keep register 1155 for total_active_power_w (working: {241.914} W)")
            
        except Exception as e:
            print(f"❌ Error during scan: {e}")
        finally:
            if client and client.connected:
                client.close()
        
        return found_registers

def main():
    scanner = EnergyRegisterScanner()
    found_registers = scanner.scan_ranges()

if __name__ == "__main__":
    main()