<x-filament-panels::page>
    @php
        $data = $this->getViewData();
        $device = $data['device'];
        $statusData = $data['status_data'];
        $readings = $data['readings'];
        $isOnline = $data['is_online'];
    @endphp

    @if(!$device)
        <div class="bg-red-50 border border-red-200 rounded-lg p-6">
            <div class="flex items-center">
                <x-heroicon-o-exclamation-triangle class="h-6 w-6 text-red-600 mr-3" />
                <h3 class="text-lg font-medium text-red-800">Device Not Found</h3>
            </div>
            <p class="mt-2 text-red-700">The Teltonika RUT device is not configured in the system.</p>
        </div>
    @else
        <!-- Status Overview -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
            <!-- System Status -->
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        @if($isOnline)
                            <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                        @else
                            <div class="w-3 h-3 bg-red-500 rounded-full"></div>
                        @endif
                    </div>
                    <div class="ml-3">
                        <h3 class="text-lg font-medium text-gray-900">System Status</h3>
                        <p class="text-sm text-gray-600">
                            {{ $isOnline ? 'Online' : 'Offline' }}
                        </p>
                        @if($statusData['last_update'])
                            <p class="text-xs text-gray-500">
                                Last update: {{ $statusData['last_update']->diffForHumans() }}
                            </p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- System Uptime -->
            @if($statusData['system_uptime'])
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <x-heroicon-o-clock class="h-8 w-8 text-blue-600 mr-3" />
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">System Uptime</h3>
                        <p class="text-2xl font-bold text-blue-600">{{ $statusData['uptime_formatted'] }}</p>
                        <p class="text-sm text-gray-600">{{ number_format($statusData['system_uptime']) }} seconds</p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Mobile Signal -->
            @if($statusData['mobile_signal'])
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <x-heroicon-o-signal class="h-8 w-8 text-green-600 mr-3" />
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Mobile Signal</h3>
                        <p class="text-2xl font-bold text-green-600">{{ $statusData['mobile_signal'] }} dBm</p>
                        <p class="text-sm text-gray-600">Quality: {{ $statusData['signal_quality'] }}</p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Temperature -->
            @if($statusData['temperature'])
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <x-heroicon-o-fire class="h-8 w-8 text-orange-600 mr-3" />
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Temperature</h3>
                        <p class="text-2xl font-bold text-orange-600">{{ $statusData['temperature'] }}°C</p>
                        <p class="text-sm text-gray-600">Status: {{ $statusData['temp_status'] }}</p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Active SIM -->
            @if($statusData['active_sim'])
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <x-heroicon-o-device-phone-mobile class="h-8 w-8 text-purple-600 mr-3" />
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Active SIM</h3>
                        <p class="text-2xl font-bold text-purple-600">SIM {{ $statusData['active_sim'] }}</p>
                        <p class="text-sm text-gray-600">Current active SIM card</p>
                    </div>
                </div>
            </div>
            @endif

            <!-- Digital Input -->
            @if($statusData['digital_input'] !== null)
            <div class="bg-white rounded-lg shadow p-6">
                <div class="flex items-center">
                    <x-heroicon-o-bolt class="h-8 w-8 text-yellow-600 mr-3" />
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Digital Input</h3>
                        <p class="text-2xl font-bold text-yellow-600">
                            {{ $statusData['digital_input'] > 0 ? 'Active' : 'Inactive' }}
                        </p>
                        <p class="text-sm text-gray-600">Value: {{ $statusData['digital_input'] }}</p>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Modbus TCP Server Status Note -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-6 mb-8">
            <div class="flex items-center">
                <x-heroicon-o-information-circle class="h-6 w-6 text-blue-600 mr-3" />
                <div>
                    <h3 class="text-lg font-medium text-blue-800">Modbus TCP Server Status</h3>
                    <p class="mt-2 text-blue-700">
                        The Modbus TCP server statistics (connected clients: 1, successful requests: 418, failed requests: 1078) 
                        are not exposed via Modbus registers and can only be viewed in the router's web interface.
                    </p>
                    <p class="mt-1 text-blue-700">
                        <strong>Current Status from Web Interface:</strong><br>
                        • Status: Up<br>
                        • Connected clients: 1<br>
                        • Time since last request: 0h 0m 0s<br>
                        • Successful requests: 418<br>
                        • Failed requests: 1078
                    </p>
                </div>
            </div>
        </div>

        <!-- Recent Readings -->
        <div class="bg-white rounded-lg shadow">
            <div class="px-6 py-4 border-b border-gray-200">
                <h3 class="text-lg font-medium text-gray-900">Recent Readings</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Timestamp
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Parameter
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Value
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Unit
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($readings as $reading)
                            @if($reading->raw)
                                @foreach($reading->raw as $param => $data)
                                    @if(is_array($data) && isset($data['parameter'], $data['value']))
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                {{ $reading->ts->format('Y-m-d H:i:s') }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                                                {{ $data['parameter'] }}
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                                @if(str_contains($data['parameter'], 'Uptime'))
                                                    @php
                                                        $value = $data['value'];
                                                        $hours = floor($value / 3600);
                                                        $minutes = floor(($value % 3600) / 60);
                                                        $seconds = $value % 60;
                                                    @endphp
                                                    {{ $hours }}h {{ $minutes }}m {{ $seconds }}s
                                                @else
                                                    {{ $data['value'] }}
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                                {{ $data['unit'] ?? '' }}
                                            </td>
                                        </tr>
                                    @endif
                                @endforeach
                            @endif
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-center text-sm text-gray-500">
                                    No readings available
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-filament-panels::page>