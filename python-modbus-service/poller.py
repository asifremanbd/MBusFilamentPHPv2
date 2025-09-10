#!/usr/bin/env python3
"""
Modbus Polling Service for Energy Monitoring System
Connects to Modbus TCP devices and sends readings to Laravel API
"""

import json
import logging
import requests
import struct
from datetime import datetime, timezone
from typing import Dict, List, Optional, Any
from dataclasses import dataclass
from pymodbus.client import ModbusTcpClient
from pymodbus.exceptions import ModbusException, ConnectionException
import time
import os
from enum import Enum
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

# Configure logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s',
    handlers=[
        logging.FileHandler('modbus_poller.log'),
        logging.StreamHandler()
    ]
)
logger = logging.getLogger(__name__)

class DeviceStatus(Enum):
    """Device connection status"""
    UNKNOWN = "unknown"
    ONLINE = "online"
    OFFLINE = "offline"

@dataclass
class RegisterConfig:
    """Configuration for a single Modbus register"""
    address: int
    parameter: str
    data_type: str  # 'float', 'int', 'uint16', 'uint32'
    scale: float = 1.0
    unit: str = ""
    description: str = ""

@dataclass
class DeviceConfig:
    """Configuration for a Modbus device"""
    device_id: int
    ip: str
    port: int = 502
    slave_id: int = 1
    timeout: int = 10
    registers: List[RegisterConfig] = None

@dataclass
class DeviceState:
    """Runtime state for a Modbus device"""
    device_id: int
    status: DeviceStatus = DeviceStatus.UNKNOWN
    consecutive_failures: int = 0
    last_success: Optional[datetime] = None
    last_failure: Optional[datetime] = None
    total_attempts: int = 0
    total_successes: int = 0

class ModbusPoller:
    """Main Modbus polling service"""
    
    def __init__(self, config_file: str = "config.json", api_url: str = None):
        self.config_file = config_file
        self.api_url = api_url or "http://localhost:8000/api/parameter-readings"
        self.status_api_url = api_url.replace('/parameter-readings', '/device-status') if api_url else "http://localhost:8000/api/device-status"
        self.devices = self.load_config()
        self.device_states = self.load_device_states()
        self.session = requests.Session()
        
        # Configuration for device status management
        self.max_consecutive_failures = int(os.getenv('MAX_CONSECUTIVE_FAILURES', '3'))
        self.offline_skip_cycles = int(os.getenv('OFFLINE_SKIP_CYCLES', '10'))  # Skip 10 cycles before retry
        self.cycle_count = self.load_cycle_count()
        self.state_file = "device_states.json"
        
    def load_config(self) -> List[DeviceConfig]:
        """Load device configuration from API or fallback to JSON file"""
        # Try to load from API first
        devices = self.load_config_from_api()
        if devices:
            return devices
        
        # Fallback to JSON file
        logger.warning("Failed to load config from API, falling back to JSON file")
        return self.load_config_from_file()
    
    def load_config_from_api(self) -> List[DeviceConfig]:
        """Load device configuration from Laravel API"""
        try:
            api_base_url = os.getenv('API_BASE_URL', 'http://localhost:8000')
            config_url = f"{api_base_url}/api/poller-config"
            
            response = self.session.get(config_url, timeout=30)
            response.raise_for_status()
            
            config_data = response.json()
            
            devices = []
            for device_data in config_data:
                registers = []
                for reg_data in device_data.get('registers', []):
                    registers.append(RegisterConfig(
                        address=reg_data['address'],
                        parameter=reg_data['parameter'],
                        data_type=reg_data.get('data_type', 'float'),
                        scale=reg_data.get('scale', 1.0),
                        unit=reg_data.get('unit', ''),
                        description=reg_data.get('description', '')
                    ))
                
                devices.append(DeviceConfig(
                    device_id=device_data['device_id'],
                    ip=device_data['ip'],
                    port=device_data.get('port', 502),
                    slave_id=device_data.get('slave_id', 1),
                    timeout=device_data.get('timeout', 10),
                    registers=registers
                ))
            
            logger.info(f"Loaded configuration from API for {len(devices)} devices")
            return devices
            
        except requests.exceptions.RequestException as e:
            logger.error(f"Failed to fetch configuration from API: {e}")
            return []
        except json.JSONDecodeError as e:
            logger.error(f"Invalid JSON response from API: {e}")
            return []
        except Exception as e:
            logger.error(f"Error loading configuration from API: {e}")
            return []
    
    def load_config_from_file(self) -> List[DeviceConfig]:
        """Load device configuration from JSON file (fallback)"""
        try:
            with open(self.config_file, 'r') as f:
                config_data = json.load(f)
            
            devices = []
            for device_data in config_data:
                registers = []
                for reg_data in device_data.get('registers', []):
                    registers.append(RegisterConfig(
                        address=reg_data['address'],
                        parameter=reg_data['parameter'],
                        data_type=reg_data.get('data_type', 'float'),
                        scale=reg_data.get('scale', 1.0),
                        unit=reg_data.get('unit', ''),
                        description=reg_data.get('description', '')
                    ))
                
                devices.append(DeviceConfig(
                    device_id=device_data['device_id'],
                    ip=device_data['ip'],
                    port=device_data.get('port', 502),
                    slave_id=device_data.get('slave_id', 1),
                    timeout=device_data.get('timeout', 10),
                    registers=registers
                ))
            
            logger.info(f"Loaded configuration from file for {len(devices)} devices")
            return devices
            
        except FileNotFoundError:
            logger.error(f"Configuration file {self.config_file} not found")
            return []
        except json.JSONDecodeError as e:
            logger.error(f"Invalid JSON in configuration file: {e}")
            return []
        except Exception as e:
            logger.error(f"Error loading configuration from file: {e}")
            return []
    
    def load_device_states(self) -> Dict[int, DeviceState]:
        """Load device states from persistent storage"""
        try:
            if os.path.exists("device_states.json"):
                with open("device_states.json", 'r') as f:
                    data = json.load(f)
                
                states = {}
                for device_id_str, state_data in data.get('device_states', {}).items():
                    device_id = int(device_id_str)
                    state = DeviceState(device_id)
                    state.status = DeviceStatus(state_data.get('status', 'unknown'))
                    state.consecutive_failures = state_data.get('consecutive_failures', 0)
                    state.total_attempts = state_data.get('total_attempts', 0)
                    state.total_successes = state_data.get('total_successes', 0)
                    
                    if state_data.get('last_success'):
                        state.last_success = datetime.fromisoformat(state_data['last_success'])
                    if state_data.get('last_failure'):
                        state.last_failure = datetime.fromisoformat(state_data['last_failure'])
                    
                    states[device_id] = state
                
                # Ensure all configured devices have states
                for device in self.devices:
                    if device.device_id not in states:
                        states[device.device_id] = DeviceState(device.device_id)
                
                logger.info(f"Loaded device states for {len(states)} devices")
                return states
            
        except Exception as e:
            logger.warning(f"Failed to load device states: {e}")
        
        # Create default states for all devices
        return {device.device_id: DeviceState(device.device_id) for device in self.devices}
    
    def load_cycle_count(self) -> int:
        """Load cycle count from persistent storage"""
        try:
            if os.path.exists("device_states.json"):
                with open("device_states.json", 'r') as f:
                    data = json.load(f)
                return data.get('cycle_count', 0)
        except Exception as e:
            logger.debug(f"Failed to load cycle count: {e}")
        return 0
    
    def save_device_states(self):
        """Save device states to persistent storage"""
        try:
            data = {
                'cycle_count': self.cycle_count,
                'device_states': {}
            }
            
            for device_id, state in self.device_states.items():
                data['device_states'][str(device_id)] = {
                    'status': state.status.value,
                    'consecutive_failures': state.consecutive_failures,
                    'total_attempts': state.total_attempts,
                    'total_successes': state.total_successes,
                    'last_success': state.last_success.isoformat() if state.last_success else None,
                    'last_failure': state.last_failure.isoformat() if state.last_failure else None,
                }
            
            with open("device_states.json", 'w') as f:
                json.dump(data, f, indent=2)
                
        except Exception as e:
            logger.warning(f"Failed to save device states: {e}")
    
    def decode_register_value(self, raw_value: int, data_type: str, scale: float = 1.0) -> float:
        """Decode raw register value based on data type and scale"""
        try:
            if data_type == 'float':
                # Convert 32-bit integer to float
                float_bytes = struct.pack('>I', raw_value)
                value = struct.unpack('>f', float_bytes)[0]
            elif data_type == 'int':
                # Signed 16-bit integer
                value = struct.unpack('>h', struct.pack('>H', raw_value & 0xFFFF))[0]
            elif data_type == 'int32':
                # Signed 32-bit integer
                value = struct.unpack('>i', struct.pack('>I', raw_value))[0]
            elif data_type == 'uint16':
                # Unsigned 16-bit integer
                value = raw_value & 0xFFFF
            elif data_type == 'uint32':
                # Unsigned 32-bit integer
                value = raw_value
            else:
                logger.warning(f"Unknown data type: {data_type}, treating as uint16")
                value = raw_value & 0xFFFF
            
            # Apply scale factor
            return float(value) * scale
            
        except Exception as e:
            logger.error(f"Error decoding register value: {e}")
            return 0.0
    
    def should_poll_device(self, device: DeviceConfig) -> bool:
        """Determine if a device should be polled based on its status"""
        state = self.device_states[device.device_id]
        
        # Always poll unknown devices (first time)
        if state.status == DeviceStatus.UNKNOWN:
            return True
        
        # Always poll online devices
        if state.status == DeviceStatus.ONLINE:
            return True
        
        # For offline devices, only poll every N cycles
        if state.status == DeviceStatus.OFFLINE:
            return self.cycle_count % self.offline_skip_cycles == 0
        
        return True
    
    def update_device_status(self, device: DeviceConfig, success: bool, error_msg: str = None):
        """Update device status based on polling result"""
        state = self.device_states[device.device_id]
        state.total_attempts += 1
        
        if success:
            state.consecutive_failures = 0
            state.total_successes += 1
            state.last_success = datetime.now(timezone.utc)
            
            # Mark as online if it wasn't already
            if state.status != DeviceStatus.ONLINE:
                state.status = DeviceStatus.ONLINE
                logger.info(f"Device {device.device_id} ({device.ip}) is now ONLINE")
                
        else:
            state.consecutive_failures += 1
            state.last_failure = datetime.now(timezone.utc)
            
            # Mark as offline after max consecutive failures
            if state.consecutive_failures >= self.max_consecutive_failures:
                if state.status != DeviceStatus.OFFLINE:
                    state.status = DeviceStatus.OFFLINE
                    logger.warning(f"Device {device.device_id} ({device.ip}) marked as OFFLINE after {state.consecutive_failures} failures")
        
        # Send status update to API
        self.send_device_status_to_api(device, state, error_msg)
        
        # Save state to persistent storage
        self.save_device_states()
    
    def send_device_status_to_api(self, device: DeviceConfig, state: DeviceState, error_msg: str = None):
        """Send device status update to Laravel API"""
        try:
            status_data = {
                'device_id': device.device_id,
                'status': state.status.value,
                'ip_address': device.ip,
                'port': device.port,
                'consecutive_failures': state.consecutive_failures,
                'total_attempts': state.total_attempts,
                'total_successes': state.total_successes,
                'last_success': state.last_success.isoformat() if state.last_success else None,
                'last_failure': state.last_failure.isoformat() if state.last_failure else None,
                'error_message': error_msg,
                'timestamp': datetime.now(timezone.utc).isoformat()
            }
            
            response = self.session.post(
                self.status_api_url,
                json=status_data,
                headers={'Content-Type': 'application/json'},
                timeout=10
            )
            
            if response.status_code not in [200, 201]:
                logger.debug(f"Status API response {response.status_code}: {response.text}")
                
        except Exception as e:
            logger.debug(f"Failed to send status update for device {device.device_id}: {e}")
    
    def read_device_registers(self, device: DeviceConfig) -> List[Dict[str, Any]]:
        """Read all registers for a single device"""
        readings = []
        client = None
        error_msg = None
        
        try:
            # Connect to Modbus device
            client = ModbusTcpClient(
                host=device.ip,
                port=device.port,
                timeout=device.timeout
            )
            
            if not client.connect():
                error_msg = f"TCP connection failed to {device.ip}:{device.port}"
                logger.debug(f"Device {device.device_id}: {error_msg}")
                self.update_device_status(device, False, error_msg)
                return readings
            
            logger.debug(f"Connected to device {device.device_id} at {device.ip}")
            
            # Read each register
            register_success_count = 0
            for register in device.registers:
                try:
                    # Determine how many registers to read based on data type
                    register_count = 1
                    if register.data_type in ['float', 'uint32', 'int32']:
                        register_count = 2
                    
                    # Read input register (function code 04) for Teltonika energy data
                    result = client.read_input_registers(
                        address=register.address,
                        count=register_count,
                        slave=device.slave_id
                    )
                    
                    if result.isError():
                        logger.debug(f"Device {device.device_id} register {register.address} error: {result}")
                        continue
                    
                    # Decode the value
                    if register_count == 2:
                        # Combine two 16-bit registers into 32-bit value
                        raw_value = (result.registers[0] << 16) | result.registers[1]
                    else:
                        raw_value = result.registers[0]
                    
                    value = self.decode_register_value(raw_value, register.data_type, register.scale)
                    
                    # Create reading record
                    reading = {
                        "device_id": device.device_id,
                        "parameter": register.parameter,
                        "value": round(value, 3),
                        "unit": register.unit,
                        "timestamp": datetime.now(timezone.utc).isoformat(),
                        "register_address": register.address,
                        "data_type": register.data_type,
                        "description": register.description
                    }
                    
                    readings.append(reading)
                    register_success_count += 1
                    logger.debug(f"Device {device.device_id} - {register.parameter}: {value} {register.unit}")
                    
                except ModbusException as e:
                    logger.debug(f"Device {device.device_id} Modbus error on register {register.address}: {e}")
                except Exception as e:
                    logger.debug(f"Device {device.device_id} unexpected error on register {register.address}: {e}")
            
            # Consider successful if we read at least one register
            if register_success_count > 0:
                logger.info(f"Device {device.device_id} ({device.ip}): Successfully read {register_success_count}/{len(device.registers)} registers")
                self.update_device_status(device, True)
            else:
                error_msg = f"No registers could be read from device"
                logger.warning(f"Device {device.device_id} ({device.ip}): {error_msg}")
                self.update_device_status(device, False, error_msg)
            
        except ConnectionException as e:
            error_msg = f"Connection error: {str(e)}"
            logger.debug(f"Device {device.device_id} ({device.ip}): {error_msg}")
            self.update_device_status(device, False, error_msg)
        except Exception as e:
            error_msg = f"Unexpected error: {str(e)}"
            logger.debug(f"Device {device.device_id} ({device.ip}): {error_msg}")
            self.update_device_status(device, False, error_msg)
        finally:
            if client and client.connected:
                client.close()
        
        return readings
    
    def send_readings_to_api(self, readings: List[Dict[str, Any]]) -> bool:
        """Send readings to Laravel API"""
        if not readings:
            return True
        
        try:
            # Send each reading individually
            success_count = 0
            for reading in readings:
                try:
                    response = self.session.post(
                        self.api_url,
                        json=reading,
                        headers={'Content-Type': 'application/json'},
                        timeout=30
                    )
                    
                    if response.status_code == 200 or response.status_code == 201:
                        success_count += 1
                        logger.debug(f"Successfully sent reading: {reading['parameter']} = {reading['value']}")
                    else:
                        logger.error(f"API error {response.status_code}: {response.text}")
                        
                except requests.exceptions.RequestException as e:
                    logger.error(f"Request error sending reading: {e}")
                except Exception as e:
                    logger.error(f"Unexpected error sending reading: {e}")
            
            logger.info(f"Sent {success_count}/{len(readings)} readings to API")
            return success_count > 0
            
        except Exception as e:
            logger.error(f"Error sending readings to API: {e}")
            return False
    
    def poll_all_devices(self) -> bool:
        """Poll all configured devices"""
        self.cycle_count += 1
        logger.info(f"Starting Modbus polling cycle #{self.cycle_count}")
        
        all_readings = []
        devices_polled = 0
        devices_successful = 0
        devices_skipped = 0
        
        # Print status summary
        online_count = sum(1 for state in self.device_states.values() if state.status == DeviceStatus.ONLINE)
        offline_count = sum(1 for state in self.device_states.values() if state.status == DeviceStatus.OFFLINE)
        unknown_count = sum(1 for state in self.device_states.values() if state.status == DeviceStatus.UNKNOWN)
        
        logger.info(f"Device status: {online_count} online, {offline_count} offline, {unknown_count} unknown")
        
        for device in self.devices:
            try:
                if not self.should_poll_device(device):
                    devices_skipped += 1
                    state = self.device_states[device.device_id]
                    logger.debug(f"Skipping device {device.device_id} ({device.ip}) - Status: {state.status.value}, Failures: {state.consecutive_failures}")
                    continue
                
                devices_polled += 1
                state = self.device_states[device.device_id]
                logger.info(f"Polling device {device.device_id} ({device.ip}) - Status: {state.status.value}")
                
                readings = self.read_device_registers(device)
                
                if readings:
                    all_readings.extend(readings)
                    devices_successful += 1
                    
            except Exception as e:
                logger.error(f"Unexpected error polling device {device.device_id}: {e}")
                self.update_device_status(device, False, f"Unexpected error: {str(e)}")
        
        # Send all readings to API
        if all_readings:
            api_success = self.send_readings_to_api(all_readings)
            if api_success:
                logger.info(f"Polling cycle #{self.cycle_count} completed: {len(all_readings)} readings from {devices_successful} devices")
            else:
                logger.error("Failed to send readings to API")
        else:
            logger.info(f"Polling cycle #{self.cycle_count} completed: No readings obtained")
        
        logger.info(f"Cycle summary: {devices_polled} polled, {devices_successful} successful, {devices_skipped} skipped")
        
        # Save final state
        self.save_device_states()
        
        return devices_successful > 0
    
    def run_single_poll(self):
        """Run a single polling cycle"""
        return self.poll_all_devices()

def main():
    """Main entry point"""
    # Get configuration from environment or use defaults
    config_file = os.getenv('MODBUS_CONFIG', 'config.json')
    api_url = os.getenv('LARAVEL_API_URL', 'http://localhost:8000/api/parameter-readings')
    
    logger.info("Starting Modbus Polling Service")
    logger.info(f"Config file: {config_file}")
    logger.info(f"API URL: {api_url}")
    
    # Create poller instance
    poller = ModbusPoller(config_file=config_file, api_url=api_url)
    
    if not poller.devices:
        logger.error("No devices configured. Please check your config.json file.")
        return
    
    # Run single polling cycle
    success = poller.run_single_poll()
    
    if success:
        logger.info("Polling cycle completed successfully")
    else:
        logger.error("Polling cycle failed")
        exit(1)

if __name__ == "__main__":
    main()