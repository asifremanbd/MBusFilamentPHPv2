<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Connected Devices
        </x-slot>

        <x-slot name="headerEnd">
            <div class="flex items-center space-x-2">
                @if($allGateways->count() > 0)
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center space-x-2 px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700">
                            <span>{{ $gateway ? $gateway->name : 'Select Gateway' }}</span>
                            <x-heroicon-o-chevron-down class="w-4 h-4" />
                        </button>
                        
                        <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 z-10 mt-2 w-56 bg-white border border-gray-300 rounded-md shadow-lg dark:bg-gray-800 dark:border-gray-600">
                            <div class="py-1">
                                @foreach($allGateways as $gatewayOption)
                                    <button wire:click="switchGateway({{ $gatewayOption->id }})" @click="open = false" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700 {{ $gateway && $gateway->id === $gatewayOption->id ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-300' : '' }}">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-2 h-2 rounded-full bg-green-500"></div>
                                            <div>
                                                <div class="font-medium">{{ $gatewayOption->name }}</div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400">{{ $gatewayOption->devices_count ?? $gatewayOption->devices()->count() }} devices</div>
                                            </div>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif
                
                {{ $this->refreshAction }}
            </div>
        </x-slot>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            @forelse ($devices as $deviceData)
                @php
                    $device = $deviceData['device'];
                    $isOnline = $deviceData['isOnline'];
                    $latestReadings = $deviceData['latestReadings'];
                    $activeAlerts = $deviceData['activeAlerts'];
                    $lastReading = $deviceData['lastReading'];
                    $powerKw = $deviceData['powerKw'];
                    $energyKwh = $deviceData['energyKwh'];
                    $voltage = $deviceData['voltage'];
                    $current = $deviceData['current'];
                    $registers = $deviceData['registers'];
                @endphp
                
                <div class="p-6 bg-white rounded-lg shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                    {{-- Device Header --}}
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center space-x-3">
                            <div class="flex-shrink-0">
                                <div class="w-3 h-3 rounded-full {{ $isOnline ? 'bg-green-500' : 'bg-red-500' }}"></div>
                            </div>
                            <div>
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                                    {{ $device->name }}
                                </h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Server ID: {{ $device->server_id }} | Type: {{ ucfirst($device->type) }}
                                </p>
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-2">
                            <x-filament::badge color="{{ $isOnline ? 'success' : 'danger' }}">
                                {{ $isOnline ? 'Online' : 'Offline' }}
                            </x-filament::badge>
                            
                            @if($activeAlerts > 0)
                                <x-filament::badge color="warning">
                                    {{ $activeAlerts }} Alert{{ $activeAlerts > 1 ? 's' : '' }}
                                </x-filament::badge>
                            @endif
                        </div>
                    </div>
                    
                    @if($registers->count() > 0)
                        {{-- Register Information Section --}}
                        <div class="mb-6">
                            <div class="grid grid-cols-2 gap-3">
                                @php
                                    $colorClasses = [
                                        ['bg' => 'from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20', 'border' => 'border-blue-200 dark:border-blue-700', 'text' => 'text-blue-700 dark:text-blue-300', 'textSmall' => 'text-blue-600 dark:text-blue-400', 'textBold' => 'text-blue-900 dark:text-blue-100', 'dot' => 'bg-blue-500'],
                                        ['bg' => 'from-yellow-50 to-yellow-100 dark:from-yellow-900/20 dark:to-yellow-800/20', 'border' => 'border-yellow-200 dark:border-yellow-700', 'text' => 'text-yellow-700 dark:text-yellow-300', 'textSmall' => 'text-yellow-600 dark:text-yellow-400', 'textBold' => 'text-yellow-900 dark:text-yellow-100', 'dot' => 'bg-yellow-500'],
                                        ['bg' => 'from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20', 'border' => 'border-green-200 dark:border-green-700', 'text' => 'text-green-700 dark:text-green-300', 'textSmall' => 'text-green-600 dark:text-green-400', 'textBold' => 'text-green-900 dark:text-green-100', 'dot' => 'bg-green-500'],
                                        ['bg' => 'from-purple-50 to-purple-100 dark:from-purple-900/20 dark:to-purple-800/20', 'border' => 'border-purple-200 dark:border-purple-700', 'text' => 'text-purple-700 dark:text-purple-300', 'textSmall' => 'text-purple-600 dark:text-purple-400', 'textBold' => 'text-purple-900 dark:text-purple-100', 'dot' => 'bg-purple-500'],
                                        ['bg' => 'from-red-50 to-red-100 dark:from-red-900/20 dark:to-red-800/20', 'border' => 'border-red-200 dark:border-red-700', 'text' => 'text-red-700 dark:text-red-300', 'textSmall' => 'text-red-600 dark:text-red-400', 'textBold' => 'text-red-900 dark:text-red-100', 'dot' => 'bg-red-500'],
                                        ['bg' => 'from-indigo-50 to-indigo-100 dark:from-indigo-900/20 dark:to-indigo-800/20', 'border' => 'border-indigo-200 dark:border-indigo-700', 'text' => 'text-indigo-700 dark:text-indigo-300', 'textSmall' => 'text-indigo-600 dark:text-indigo-400', 'textBold' => 'text-indigo-900 dark:text-indigo-100', 'dot' => 'bg-indigo-500']
                                    ];
                                @endphp
                                
                                @foreach($registers->take(6) as $index => $register)
                                    @php
                                        $colors = $colorClasses[$index % count($colorClasses)];
                                        
                                        // Get the latest reading value for this register's parameter
                                        $value = 0;
                                        $parameterName = strtolower($register->parameter_name);
                                        
                                        if (str_contains($parameterName, 'voltage')) {
                                            $value = $voltage;
                                        } elseif (str_contains($parameterName, 'current')) {
                                            $value = $current;
                                        } elseif (str_contains($parameterName, 'power')) {
                                            $value = $powerKw;
                                        } elseif (str_contains($parameterName, 'energy')) {
                                            $value = $energyKwh;
                                        } else {
                                            // Try to get value from latest reading based on parameter name
                                            $latestReading = $device->readings()
                                                ->whereRaw('JSON_EXTRACT(raw, "$.parameter_type") = ?', [$register->parameter_name])
                                                ->orderBy('ts', 'desc')
                                                ->first();
                                            if ($latestReading && $latestReading->raw) {
                                                $rawData = json_decode($latestReading->raw, true);
                                                $value = $rawData['value'] ?? 0;
                                            }
                                        }
                                    @endphp
                                    
                                    <div class="p-4 bg-gradient-to-r {{ $colors['bg'] }} rounded-lg border {{ $colors['border'] }}">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center space-x-2">
                                                <div class="w-2 h-2 rounded-full {{ $colors['dot'] }}"></div>
                                                <span class="text-sm font-medium {{ $colors['text'] }}">{{ $register->parameter_name }}</span>
                                            </div>
                                            <span class="text-xs {{ $colors['textSmall'] }}">Reg: {{ $register->register_address }}</span>
                                        </div>
                                        <div class="text-xl font-bold {{ $colors['textBold'] }} mb-1">
                                            {{ number_format($value, 2) }} {{ $register->unit }}
                                        </div>
                                        <div class="text-xs {{ $colors['textSmall'] }}">
                                            {{ ucfirst($register->data_type) }} | {{ $register->notes ?? 'Input Register' }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                        
                        {{-- Device Status Footer --}}
                        <div class="pt-4 border-t border-gray-200 dark:border-gray-600">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <div class="flex items-center space-x-2">
                                        <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
                                        <span class="text-sm text-gray-600 dark:text-gray-400">Live Data</span>
                                    </div>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">
                                        Last Update: {{ $lastReading ? $lastReading->ts->format('M d, H:i:s') : 'No data' }}
                                    </span>
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    Modbus TCP | Unit ID: 1
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-8">
                            <x-heroicon-o-exclamation-triangle class="w-12 h-12 mx-auto text-gray-400 mb-4" />
                            <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Register Data</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">No recent readings available for this device</p>
                        </div>
                    @endif
                </div>
            @empty
                <div class="text-center py-12">
                    <x-heroicon-o-device-phone-mobile class="w-12 h-12 mx-auto text-gray-400 mb-4" />
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Devices Found</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        @if($gateway ?? null)
                            No devices are configured for {{ $gateway->name }}.
                        @else
                            No gateway selected or no devices configured.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
