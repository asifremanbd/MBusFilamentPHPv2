#!/usr/bin/env python3
"""
Teltonika RUT956 Modbus Diagnostic Tool
Single-shot diagnostic for energy monitoring registers
"""

import os
import sys
import json
import struct
from typing import Dict, Tuple, Optional
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusException, ConnectionException
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

class TeltonikaDiagnostic:
    def __init__(self):
        # Load configuration from environment variables
        self.host = os.getenv('MODBUS_HOST', '192.168.1.1')
        self.port = int(os.getenv('MODBUS_PORT', '502'))
        self.unit_id = int(os.getenv('MODBUS_UNIT_ID', '1'))
        self.timeout_ms = int(os.getenv('MODBUS_TIMEOUT_MS', '3000'))
        self.timeout_s = self.timeout_ms / 1000.0
        
        # Register definitions for Teltonika RUT956 energy monitoring
        self.registers = {
            'total_kwh': {
                'address': 1153,
                'name': 'Total kWh',
                'unit': 'kWh',
                'range': (0, None)  # Non-negative, no upper limit
            },
            'total_active_power_w': {
                'address': 1155,
                'name': 'Total Active Power',
                'unit': 'W',
                'range': (0, 50000)
            },
            'current_l1': {
                'address': 1154,
                'name': 'Current L1 (Primary)',
                'unit': 'A',
                'range': (0, 200)
            },
            'current_l1_alt': {
                'address': 1157,
                'name': 'Current L1 (Alternative)',
                'unit': 'A',
                'range': (0, 200)
            }
        }
        
        # Store endianness preference (will be determined during first run)
        self.preferred_endianness = None
        self.endianness_file = 'teltonika_endianness.json'
        self.load_endianness_preference()
    
    def load_endianness_preference(self):
        """Load previously determined endianness preference"""
        try:
            if os.path.exists(self.endianness_file):
                with open(self.endianness_file, 'r') as f:
                    data = json.load(f)
                    self.preferred_endianness = data.get('endianness')
                    print(f"Loaded endianness preference: {self.preferred_endianness}")
        except Exception as e:
            print(f"Warning: Could not load endianness preference: {e}")
    
    def save_endianness_preference(self, endianness: str):
        """Save determined endianness preference for future use"""
        try:
            data = {
                'endianness': endianness,
                'host': self.host,
                'determined_at': str(os.times())
            }
            with open(self.endianness_file, 'w') as f:
                json.dump(data, f, indent=2)
            print(f"Saved endianness preference: {endianness}")
        except Exception as e:
            print(f"Warning: Could not save endianness preference: {e}")
    
    def decode_float_both_ways(self, word1: int, word2: int) -> Tuple[float, float]:
        """
        Decode two 16-bit words as float in both possible endianness configurations
        Returns: (big_endian_value, word_swapped_value)
        """
        # Big-endian (standard): high word first, then low word
        big_endian_bytes = struct.pack('>HH', word1, word2)
        big_endian_float = struct.unpack('>f', big_endian_bytes)[0]
        
        # Word-swapped: low word first, then high word
        word_swapped_bytes = struct.pack('>HH', word2, word1)
        word_swapped_float = struct.unpack('>f', word_swapped_bytes)[0]
        
        return big_endian_float, word_swapped_float
    
    def is_value_in_range(self, value: float, register_key: str) -> bool:
        """Check if a value is within expected range for the register"""
        if not isinstance(value, (int, float)) or not (value == value):  # Check for NaN
            return False
        
        range_min, range_max = self.registers[register_key]['range']
        
        if range_min is not None and value < range_min:
            return False
        if range_max is not None and value > range_max:
            return False
        
        return True
    
    def determine_correct_endianness(self, register_key: str, big_endian: float, word_swapped: float) -> Optional[str]:
        """Determine which endianness produces a sensible value"""
        big_endian_valid = self.is_value_in_range(big_endian, register_key)
        word_swapped_valid = self.is_value_in_range(word_swapped, register_key)
        
        if big_endian_valid and not word_swapped_valid:
            return 'big_endian'
        elif word_swapped_valid and not big_endian_valid:
            return 'word_swapped'
        elif big_endian_valid and word_swapped_valid:
            # Both are valid, prefer the saved preference or big-endian as default
            return self.preferred_endianness or 'big_endian'
        else:
            # Neither is valid
            return None
    
    def read_register(self, client: ModbusTcpClient, address: int) -> Optional[Tuple[int, int]]:
        """Read a single 32-bit register (2 words) using Function 04 (Input Registers)"""
        try:
            result = client.read_input_registers(
                address=address,
                count=2,
                slave=self.unit_id
            )
            
            if result.isError():
                print(f"  ❌ Modbus error: {result}")
                return None
            
            if len(result.registers) != 2:
                print(f"  ❌ Expected 2 registers, got {len(result.registers)}")
                return None
            
            return result.registers[0], result.registers[1]
            
        except ModbusException as e:
            print(f"  ❌ Modbus exception: {e}")
            return None
        except Exception as e:
            print(f"  ❌ Unexpected error: {e}")
            return None
    
    def run_diagnostic(self) -> Dict:
        """Run complete diagnostic on all registers"""
        print("=" * 70)
        print("TELTONIKA RUT956 MODBUS DIAGNOSTIC")
        print("=" * 70)
        print(f"Host: {self.host}:{self.port}")
        print(f"Unit ID: {self.unit_id}")
        print(f"Timeout: {self.timeout_s}s")
        print(f"Function: 04 (Read Input Registers)")
        print()
        
        results = {
            'host': self.host,
            'port': self.port,
            'unit_id': self.unit_id,
            'success': False,
            'registers': {},
            'endianness_used': None,
            'summary': 'FAIL'
        }
        
        client = None
        
        try:
            # Connect to device
            client = ModbusTcpClient(host=self.host, port=self.port, timeout=self.timeout_s)
            
            print("Connecting to device...")
            if not client.connect():
                print("❌ TCP connection failed")
                results['summary'] = 'FAIL - TCP connection failed'
                return results
            
            print("✅ TCP connection established")
            print()
            
            successful_reads = 0
            endianness_votes = {'big_endian': 0, 'word_swapped': 0}
            
            # Test each register
            for reg_key, reg_info in self.registers.items():
                address = reg_info['address']
                name = reg_info['name']
                unit = reg_info['unit']
                
                print(f"Testing register {address} ({name})...")
                
                # Read the register
                words = self.read_register(client, address)
                if words is None:
                    results['registers'][reg_key] = {
                        'address': address,
                        'success': False,
                        'error': 'Read failed'
                    }
                    continue
                
                word1, word2 = words
                print(f"  Raw words: {word1:04X} {word2:04X} (hex) = {word1} {word2} (dec)")
                
                # Decode both ways
                big_endian, word_swapped = self.decode_float_both_ways(word1, word2)
                print(f"  Big-endian float: {big_endian:.3f} {unit}")
                print(f"  Word-swapped float: {word_swapped:.3f} {unit}")
                
                # Determine correct endianness
                correct_endianness = self.determine_correct_endianness(reg_key, big_endian, word_swapped)
                
                if correct_endianness:
                    endianness_votes[correct_endianness] += 1
                    chosen_value = big_endian if correct_endianness == 'big_endian' else word_swapped
                    in_range = self.is_value_in_range(chosen_value, reg_key)
                    
                    print(f"  ✅ Chosen: {correct_endianness} = {chosen_value:.3f} {unit} {'(IN RANGE)' if in_range else '(OUT OF RANGE)'}")
                    successful_reads += 1
                    
                    results['registers'][reg_key] = {
                        'address': address,
                        'success': True,
                        'raw_words': [word1, word2],
                        'big_endian': big_endian,
                        'word_swapped': word_swapped,
                        'chosen_endianness': correct_endianness,
                        'chosen_value': chosen_value,
                        'unit': unit,
                        'in_range': in_range
                    }
                else:
                    print(f"  ❌ Neither endianness produces valid value")
                    results['registers'][reg_key] = {
                        'address': address,
                        'success': False,
                        'raw_words': [word1, word2],
                        'big_endian': big_endian,
                        'word_swapped': word_swapped,
                        'error': 'No valid endianness found'
                    }
                
                print()
            
            # Determine overall endianness preference
            if endianness_votes['big_endian'] > endianness_votes['word_swapped']:
                chosen_endianness = 'big_endian'
            elif endianness_votes['word_swapped'] > endianness_votes['big_endian']:
                chosen_endianness = 'word_swapped'
            else:
                chosen_endianness = self.preferred_endianness or 'big_endian'
            
            results['endianness_used'] = chosen_endianness
            
            # Save endianness preference if we determined one
            if successful_reads > 0:
                self.save_endianness_preference(chosen_endianness)
            
            # Generate summary
            if successful_reads == len(self.registers):
                results['success'] = True
                results['summary'] = f'OK - All {successful_reads} registers read successfully'
                print("🎉 DIAGNOSTIC PASSED")
            elif successful_reads > 0:
                results['success'] = True
                results['summary'] = f'PARTIAL - {successful_reads}/{len(self.registers)} registers read successfully'
                print(f"⚠️  PARTIAL SUCCESS - {successful_reads}/{len(self.registers)} registers")
            else:
                results['summary'] = 'FAIL - No registers could be read'
                print("❌ DIAGNOSTIC FAILED")
            
            print(f"\nEndianness preference: {chosen_endianness}")
            print(f"Summary: {results['summary']}")
            
        except ConnectionException as e:
            results['summary'] = f'FAIL - Connection error: {str(e)}'
            print(f"❌ Connection error: {e}")
        except Exception as e:
            results['summary'] = f'FAIL - Unexpected error: {str(e)}'
            print(f"❌ Unexpected error: {e}")
        finally:
            if client and client.connected:
                client.close()
        
        return results

def main():
    """Main entry point"""
    diagnostic = TeltonikaDiagnostic()
    results = diagnostic.run_diagnostic()
    
    # Exit with appropriate code
    sys.exit(0 if results['success'] else 1)

if __name__ == "__main__":
    main()