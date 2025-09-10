#!/usr/bin/env python3
"""
Simple health check server for Teltonika Modbus service
Provides /health/modbus endpoint for monitoring
"""

import os
import json
import struct
from flask import Flask, jsonify
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusException, ConnectionException
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

app = Flask(__name__)

class ModbusHealthChecker:
    def __init__(self):
        self.host = os.getenv('MODBUS_HOST', '192.168.1.1')
        self.port = int(os.getenv('MODBUS_PORT', '502'))
        self.unit_id = int(os.getenv('MODBUS_UNIT_ID', '1'))
        self.timeout_ms = int(os.getenv('MODBUS_TIMEOUT_MS', '3000'))
        self.timeout_s = self.timeout_ms / 1000.0
        
        # Load endianness preference
        self.preferred_endianness = self.load_endianness_preference()
    
    def load_endianness_preference(self):
        """Load previously determined endianness preference"""
        try:
            if os.path.exists('teltonika_endianness.json'):
                with open('teltonika_endianness.json', 'r') as f:
                    data = json.load(f)
                    return data.get('endianness', 'big_endian')
        except:
            pass
        return 'big_endian'
    
    def decode_float_both_ways(self, word1: int, word2: int):
        """Decode two 16-bit words as float in both endianness configurations"""
        # Big-endian
        big_endian_bytes = struct.pack('>HH', word1, word2)
        big_endian_float = struct.unpack('>f', big_endian_bytes)[0]
        
        # Word-swapped
        word_swapped_bytes = struct.pack('>HH', word2, word1)
        word_swapped_float = struct.unpack('>f', word_swapped_bytes)[0]
        
        return big_endian_float, word_swapped_float
    
    def is_current_valid(self, value: float) -> bool:
        """Check if current value is in expected range (0-200A)"""
        return isinstance(value, (int, float)) and 0 <= value <= 200 and value == value  # NaN check
    
    def check_current_register(self):
        """Check current register 1154 for health monitoring"""
        result = {
            'host': self.host,
            'port': self.port,
            'unit_id': self.unit_id,
            'register': 1154,
            'success': False,
            'error': None,
            'raw_words': None,
            'big_endian_float': None,
            'word_swapped_float': None,
            'chosen_endianness': self.preferred_endianness,
            'chosen_value': None,
            'valid': False
        }
        
        client = None
        
        try:
            # Connect to device
            client = ModbusTcpClient(host=self.host, port=self.port, timeout=self.timeout_s)
            
            if not client.connect():
                result['error'] = 'TCP connection failed'
                return result
            
            # Read current register (1154) using Function 04
            modbus_result = client.read_input_registers(
                address=1154,
                count=2,
                slave=self.unit_id
            )
            
            if modbus_result.isError():
                result['error'] = f'Modbus error: {modbus_result}'
                return result
            
            if len(modbus_result.registers) != 2:
                result['error'] = f'Expected 2 registers, got {len(modbus_result.registers)}'
                return result
            
            # Extract raw words
            word1, word2 = modbus_result.registers
            result['raw_words'] = [word1, word2]
            
            # Decode both ways
            big_endian, word_swapped = self.decode_float_both_ways(word1, word2)
            result['big_endian_float'] = big_endian
            result['word_swapped_float'] = word_swapped
            
            # Choose correct endianness
            if self.preferred_endianness == 'word_swapped':
                chosen_value = word_swapped
            else:
                chosen_value = big_endian
            
            # If preferred doesn't work, try the other
            if not self.is_current_valid(chosen_value):
                if self.preferred_endianness == 'big_endian':
                    chosen_value = word_swapped
                    result['chosen_endianness'] = 'word_swapped'
                else:
                    chosen_value = big_endian
                    result['chosen_endianness'] = 'big_endian'
            
            result['chosen_value'] = chosen_value
            result['valid'] = self.is_current_valid(chosen_value)
            result['success'] = True
            
        except ConnectionException as e:
            result['error'] = f'Connection error: {str(e)}'
        except ModbusException as e:
            result['error'] = f'Modbus exception: {str(e)}'
        except Exception as e:
            result['error'] = f'Unexpected error: {str(e)}'
        finally:
            if client and client.connected:
                client.close()
        
        return result

# Create health checker instance
health_checker = ModbusHealthChecker()

@app.route('/health/modbus')
def modbus_health():
    """Health check endpoint for Modbus connection"""
    result = health_checker.check_current_register()
    
    # Determine HTTP status code
    if result['success'] and result['valid']:
        status_code = 200
    elif result['success']:
        status_code = 206  # Partial content - read succeeded but value invalid
    else:
        status_code = 503  # Service unavailable
    
    return jsonify(result), status_code

@app.route('/health')
def general_health():
    """General health check endpoint"""
    return jsonify({
        'status': 'ok',
        'service': 'teltonika-modbus-service',
        'host': health_checker.host,
        'port': health_checker.port
    })

if __name__ == '__main__':
    port = int(os.getenv('HEALTH_SERVER_PORT', '5000'))
    debug = os.getenv('FLASK_DEBUG', 'False').lower() == 'true'
    
    print(f"Starting Modbus Health Server on port {port}")
    print(f"Modbus target: {health_checker.host}:{health_checker.port}")
    print(f"Health endpoint: http://localhost:{port}/health/modbus")
    
    app.run(host='0.0.0.0', port=port, debug=debug)