# Teltonika RUT956 Modbus Polling Service

A Python service specifically configured for polling Teltonika RUT956 energy monitoring data via Modbus TCP and sending readings to a Laravel API endpoint.

## Features

- **Teltonika RUT956 Support**: Optimized for RUT956 energy monitoring registers
- **Input Register Polling**: Uses Function 04 (Read Input Registers) for energy data
- **Float Decoding**: Handles 32-bit float values with automatic endianness detection
- **Health Monitoring**: Built-in health check endpoint for monitoring
- **Diagnostic Tools**: Single-shot diagnostic for troubleshooting
- **Environment Configuration**: All connection parameters configurable via environment variables
- **API Integration**: Sends readings to Laravel `/api/parameter-readings` endpoint
- **Comprehensive Logging**: Detailed logs for monitoring and debugging
- **Error Handling**: Robust error handling with retry logic

## Installation

### 1. Install Python Dependencies

```bash
cd python-modbus-service
pip install -r requirements.txt
```

### 2. Configure Environment Variables

The `.env` file is already configured for Teltonika RUT956:

```env
# Laravel API Configuration
LARAVEL_API_URL=http://127.0.0.1:8000/api/parameter-readings

# Modbus Configuration - Teltonika RUT956
MODBUS_HOST=192.168.1.1
MODBUS_PORT=502
MODBUS_UNIT_ID=1
MODBUS_TIMEOUT_MS=3000
POLL_INTERVAL_MIN=30

# Other settings
MODBUS_CONFIG=config.json
LOG_LEVEL=INFO
```

### 3. Teltonika RUT956 Configuration

The service is pre-configured for these Teltonika energy monitoring registers:

- **1153**: Total kWh (32-bit float)
- **1155**: Total Active Power (W) (32-bit float)  
- **1157**: Voltage L1-N (32-bit float)
- **1159**: Current L1 (32-bit float)

All registers use **Function 04 (Read Input Registers)** with **Unit ID 1**.

## Usage

### Teltonika Diagnostic (Recommended First Step)

Run the diagnostic to test your Teltonika RUT956 connection:

```bash
python teltonika_diagnostic.py
```

**Good Output Example:**
```
======================================================================
TELTONIKA RUT956 MODBUS DIAGNOSTIC
======================================================================
Host: 192.168.1.1:502
Unit ID: 1
Timeout: 3.0s
Function: 04 (Read Input Registers)

Connecting to device...
✅ TCP connection established

Testing register 1153 (Total kWh)...
  Raw words: 4248 15729 (hex) = 16968 15729 (dec)
  Big-endian float: 1234.567 kWh
  Word-swapped float: 2.345e+20 kWh
  ✅ Chosen: big_endian = 1234.567 kWh (IN RANGE)

Testing register 1155 (Total Active Power)...
  Raw words: 4512 8192 (hex) = 18192 8192 (dec)
  Big-endian float: 2500.000 W
  Word-swapped float: 1.234e+15 W
  ✅ Chosen: big_endian = 2500.000 W (IN RANGE)

Testing register 1157 (Voltage L1-N)...
  Raw words: 4358 0 (hex) = 17240 0 (dec)
  Big-endian float: 230.000 V
  Word-swapped float: 0.000 V
  ✅ Chosen: big_endian = 230.000 V (IN RANGE)

Testing register 1159 (Current L1)...
  Raw words: 4140 0 (hex) = 16704 0 (dec)
  Big-endian float: 12.500 A
  Word-swapped float: 0.000 A
  ✅ Chosen: big_endian = 12.500 A (IN RANGE)

🎉 DIAGNOSTIC PASSED
Endianness preference: big_endian
Summary: OK - All 4 registers read successfully
```

### Single Polling Cycle

Run a single polling cycle:

```bash
python poller.py
```

### Scheduled Polling

Run the scheduler for continuous polling every 30 minutes:

```bash
python scheduler.py
```

### Health Check Server

Start the health monitoring server:

```bash
python health_server.py
```

Then check health at: `http://localhost:5000/health/modbus`

## Configuration

### Device Configuration

Each device in `config.json` has the following properties:

- **device_id**: Unique identifier (must match Laravel database)
- **ip**: IP address of the Modbus device
- **port**: Modbus port (default: 502)
- **slave_id**: Modbus slave ID
- **timeout**: Connection timeout in seconds
- **registers**: Array of register configurations

### Register Configuration

Each register has the following properties:

- **address**: Modbus register address
- **parameter**: Parameter name (must match Laravel database)
- **data_type**: Data type (`float`, `int`, `uint16`, `uint32`)
- **scale**: Scale factor to apply to the value
- **unit**: Unit of measurement
- **description**: Human-readable description

### Data Types

- **float**: 32-bit floating point (requires 2 registers)
- **int**: 16-bit signed integer
- **uint16**: 16-bit unsigned integer
- **uint32**: 32-bit unsigned integer (requires 2 registers)

## Health Monitoring

### Health Check Endpoint

The service includes a Flask-based health check server:

```bash
python health_server.py
```

**Health Endpoint**: `GET /health/modbus`

**Successful Response (200 OK):**
```json
{
  "host": "192.168.1.1",
  "port": 502,
  "unit_id": 1,
  "register": 1157,
  "success": true,
  "error": null,
  "raw_words": [4358, 0],
  "big_endian_float": 230.0,
  "word_swapped_float": 0.0,
  "chosen_endianness": "big_endian",
  "chosen_value": 230.0,
  "valid": true
}
```

**Failed Response (503 Service Unavailable):**
```json
{
  "host": "192.168.1.1",
  "port": 502,
  "unit_id": 1,
  "register": 1157,
  "success": false,
  "error": "TCP connection failed",
  "raw_words": null,
  "big_endian_float": null,
  "word_swapped_float": null,
  "chosen_endianness": "big_endian",
  "chosen_value": null,
  "valid": false
}
```

## API Integration

The service sends readings to the Laravel API in this format:

```json
{
  "device_id": 1,
  "parameter": "voltage_l1_n",
  "value": 230.0,
  "unit": "V",
  "timestamp": "2025-08-30T16:00:00Z",
  "register_address": 1157,
  "data_type": "float",
  "description": "Line 1 to neutral voltage"
}
```

## Logging

The service creates two log files:

- `modbus_poller.log`: Individual polling cycles
- `scheduler.log`: Scheduler operations

Log levels can be set via environment variable:

```bash
export LOG_LEVEL=DEBUG  # More detailed logging
```

## Error Handling

The service includes robust error handling:

- **Connection Failures**: Logs connection errors and continues with other devices
- **Register Read Errors**: Logs individual register failures and continues
- **API Errors**: Logs API communication errors
- **Configuration Errors**: Validates configuration on startup

## Troubleshooting

### Diagnostic Error Messages

**"TCP connection failed"**
- Check if RUT956 is powered on and connected to network
- Verify IP address (default: 192.168.1.1)
- Check if Modbus TCP Server is enabled in RUT956 web interface
- Verify firewall settings

**"Modbus error: IllegalAddress"**
- Register 1025 exists but is disabled - this is normal, ignore it
- Registers 1153, 1155, 1157, 1159 should be enabled in RUT956
- Check RUT956 Modbus configuration in web interface

**"No valid endianness found"**
- Values are outside expected ranges
- Check RUT956 energy monitoring configuration
- Verify actual voltage/current values are reasonable

**"Neither endianness produces valid value"**
- Register may not contain energy data
- Check RUT956 energy monitoring setup
- Verify energy meter is connected to RUT956

### Expected Value Ranges

The diagnostic checks these ranges:
- **voltage_l1_n**: 180–260 V (typical mains voltage)
- **current_l1**: 0–200 A (reasonable current range)
- **total_active_power_w**: 0–50,000 W (up to 50kW)
- **total_kwh**: ≥ 0 (non-negative energy consumption)

### Common Teltonika Issues

1. **Modbus TCP Server Disabled**
   - Log into RUT956 web interface
   - Go to Services → Modbus → Modbus TCP Server
   - Enable the service and set port to 502

2. **Energy Monitoring Not Configured**
   - Check Services → Energy Monitor
   - Verify energy meter connection
   - Enable required data sources

3. **Wrong Register Addresses**
   - Different RUT956 firmware versions may have different addresses
   - Check your specific firmware documentation
   - Use diagnostic to test different addresses

### Debug Mode

Enable debug logging:

```bash
export LOG_LEVEL=DEBUG
python teltonika_diagnostic.py
```

## Production Deployment

### Systemd Service (Linux)

Create `/etc/systemd/system/modbus-poller.service`:

```ini
[Unit]
Description=Modbus Polling Service
After=network.target

[Service]
Type=simple
User=modbus
WorkingDirectory=/opt/modbus-poller
Environment=PATH=/opt/modbus-poller/venv/bin
ExecStart=/opt/modbus-poller/venv/bin/python scheduler.py
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
```

Enable and start the service:

```bash
sudo systemctl enable modbus-poller
sudo systemctl start modbus-poller
```

### Windows Service

Use a tool like NSSM to create a Windows service:

```bash
nssm install ModbusPoller "C:\Python39\python.exe" "C:\modbus-poller\scheduler.py"
nssm start ModbusPoller
```

## Security Considerations

- Use HTTPS for API communication in production
- Implement API authentication
- Restrict network access to Modbus devices
- Use dedicated service accounts
- Monitor logs for suspicious activity

## Performance

- Each device is polled sequentially
- Connection timeouts prevent hanging
- Failed devices don't block others
- Logs are rotated to prevent disk space issues

## Monitoring

Monitor the service using:

- Log files: `modbus_poller.log`, `scheduler.log`
- System metrics: CPU, memory, network
- API response times
- Device connectivity status

## Support

For issues and questions:

1. Check the logs for error messages
2. Verify configuration syntax
3. Test network connectivity
4. Review API endpoint status 

## Register Map Configuration

The service uses `teltonika_registers.json` for register definitions:

```json
{
  "unit_id": 1,
  "table": "input",
  "endianness": "auto",
  "points": {
    "total_kwh": {
      "address": 1153,
      "words": 2,
      "type": "float",
      "description": "Total energy consumption in kWh",
      "unit": "kWh",
      "range": [0, null]
    },
    "total_active_power_w": {
      "address": 1155,
      "words": 2,
      "type": "float",
      "description": "Total active power in watts", 
      "unit": "W",
      "range": [0, 50000]
    },
    "voltage_l1_n": {
      "address": 1157,
      "words": 2,
      "type": "float",
      "description": "Line 1 to neutral voltage",
      "unit": "V",
      "range": [180, 260]
    },
    "current_l1": {
      "address": 1159,
      "words": 2,
      "type": "float",
      "description": "Line 1 current",
      "unit": "A",
      "range": [0, 200]
    }
  }
}
```

## Quick Start

1. **Run diagnostic first:**
   ```bash
   python teltonika_diagnostic.py
   ```

2. **If diagnostic passes, start polling:**
   ```bash
   python poller.py
   ```

3. **For continuous monitoring:**
   ```bash
   python scheduler.py
   ```

4. **For health monitoring:**
   ```bash
   python health_server.py
   ``` 