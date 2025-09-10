<?php if (isset($component)) { $__componentOriginalb525200bfa976483b4eaa0b7685c6e24 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalb525200bfa976483b4eaa0b7685c6e24 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament-widgets::components.widget','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('filament-widgets::widget'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
    <?php if (isset($component)) { $__componentOriginalee08b1367eba38734199cf7829b1d1e9 = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginalee08b1367eba38734199cf7829b1d1e9 = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.section','data' => []] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('filament::section'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes([]); ?>
         <?php $__env->slot('heading', null, []); ?> 
            Connected Devices
         <?php $__env->endSlot(); ?>

         <?php $__env->slot('headerEnd', null, []); ?> 
            <div class="flex items-center space-x-2">
                <?php if($allGateways->count() > 0): ?>
                    <div class="relative" x-data="{ open: false }">
                        <button @click="open = !open" class="flex items-center space-x-2 px-3 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-600 dark:hover:bg-gray-700">
                            <span><?php echo e($gateway ? $gateway->name : 'Select Gateway'); ?></span>
                            <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('heroicon-o-chevron-down'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(BladeUI\Icons\Components\Svg::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'w-4 h-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
                        </button>
                        
                        <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 z-10 mt-2 w-56 bg-white border border-gray-300 rounded-md shadow-lg dark:bg-gray-800 dark:border-gray-600">
                            <div class="py-1">
                                <?php $__currentLoopData = $allGateways; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $gatewayOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <button wire:click="switchGateway(<?php echo e($gatewayOption->id); ?>)" @click="open = false" class="flex items-center w-full px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700 <?php echo e($gateway && $gateway->id === $gatewayOption->id ? 'bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-300' : ''); ?>">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-2 h-2 rounded-full bg-green-500"></div>
                                            <div>
                                                <div class="font-medium"><?php echo e($gatewayOption->name); ?></div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400"><?php echo e($gatewayOption->devices_count ?? $gatewayOption->devices()->count()); ?> devices</div>
                                            </div>
                                        </div>
                                    </button>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
                
                <?php echo e($this->refreshAction); ?>

            </div>
         <?php $__env->endSlot(); ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <?php $__empty_1 = true; $__currentLoopData = $devices; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $deviceData): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); $__empty_1 = false; ?>
                <?php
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
                ?>
                
                <div class="p-6 bg-white rounded-lg shadow-sm border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                    
                    <div class="flex items-center justify-between mb-6">
                        <div class="flex items-center space-x-3">
                            <div class="flex-shrink-0">
                                <div class="w-3 h-3 rounded-full <?php echo e($isOnline ? 'bg-green-500' : 'bg-red-500'); ?>"></div>
                            </div>
                            <div>
                                <h3 class="text-lg font-medium text-gray-900 dark:text-white">
                                    <?php echo e($device->name); ?>

                                </h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400">
                                    Server ID: <?php echo e($device->server_id); ?> | Type: <?php echo e(ucfirst($device->type)); ?>

                                </p>
                            </div>
                        </div>
                        
                        <div class="flex items-center space-x-2">
                            <?php if (isset($component)) { $__componentOriginal986dce9114ddce94a270ab00ce6c273d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal986dce9114ddce94a270ab00ce6c273d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.badge','data' => ['color' => ''.e($isOnline ? 'success' : 'danger').'']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('filament::badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => ''.e($isOnline ? 'success' : 'danger').'']); ?>
                                <?php echo e($isOnline ? 'Online' : 'Offline'); ?>

                             <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal986dce9114ddce94a270ab00ce6c273d)): ?>
<?php $attributes = $__attributesOriginal986dce9114ddce94a270ab00ce6c273d; ?>
<?php unset($__attributesOriginal986dce9114ddce94a270ab00ce6c273d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal986dce9114ddce94a270ab00ce6c273d)): ?>
<?php $component = $__componentOriginal986dce9114ddce94a270ab00ce6c273d; ?>
<?php unset($__componentOriginal986dce9114ddce94a270ab00ce6c273d); ?>
<?php endif; ?>
                            
                            <?php if($activeAlerts > 0): ?>
                                <?php if (isset($component)) { $__componentOriginal986dce9114ddce94a270ab00ce6c273d = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal986dce9114ddce94a270ab00ce6c273d = $attributes; } ?>
<?php $component = Illuminate\View\AnonymousComponent::resolve(['view' => 'filament::components.badge','data' => ['color' => 'warning']] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('filament::badge'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(Illuminate\View\AnonymousComponent::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes(['color' => 'warning']); ?>
                                    <?php echo e($activeAlerts); ?> Alert<?php echo e($activeAlerts > 1 ? 's' : ''); ?>

                                 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal986dce9114ddce94a270ab00ce6c273d)): ?>
<?php $attributes = $__attributesOriginal986dce9114ddce94a270ab00ce6c273d; ?>
<?php unset($__attributesOriginal986dce9114ddce94a270ab00ce6c273d); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal986dce9114ddce94a270ab00ce6c273d)): ?>
<?php $component = $__componentOriginal986dce9114ddce94a270ab00ce6c273d; ?>
<?php unset($__componentOriginal986dce9114ddce94a270ab00ce6c273d); ?>
<?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if($registers->count() > 0): ?>
                        
                        <div class="mb-6">
                            <div class="grid grid-cols-2 gap-3">
                                <?php
                                    $colorClasses = [
                                        ['bg' => 'from-blue-50 to-blue-100 dark:from-blue-900/20 dark:to-blue-800/20', 'border' => 'border-blue-200 dark:border-blue-700', 'text' => 'text-blue-700 dark:text-blue-300', 'textSmall' => 'text-blue-600 dark:text-blue-400', 'textBold' => 'text-blue-900 dark:text-blue-100', 'dot' => 'bg-blue-500'],
                                        ['bg' => 'from-yellow-50 to-yellow-100 dark:from-yellow-900/20 dark:to-yellow-800/20', 'border' => 'border-yellow-200 dark:border-yellow-700', 'text' => 'text-yellow-700 dark:text-yellow-300', 'textSmall' => 'text-yellow-600 dark:text-yellow-400', 'textBold' => 'text-yellow-900 dark:text-yellow-100', 'dot' => 'bg-yellow-500'],
                                        ['bg' => 'from-green-50 to-green-100 dark:from-green-900/20 dark:to-green-800/20', 'border' => 'border-green-200 dark:border-green-700', 'text' => 'text-green-700 dark:text-green-300', 'textSmall' => 'text-green-600 dark:text-green-400', 'textBold' => 'text-green-900 dark:text-green-100', 'dot' => 'bg-green-500'],
                                        ['bg' => 'from-purple-50 to-purple-100 dark:from-purple-900/20 dark:to-purple-800/20', 'border' => 'border-purple-200 dark:border-purple-700', 'text' => 'text-purple-700 dark:text-purple-300', 'textSmall' => 'text-purple-600 dark:text-purple-400', 'textBold' => 'text-purple-900 dark:text-purple-100', 'dot' => 'bg-purple-500'],
                                        ['bg' => 'from-red-50 to-red-100 dark:from-red-900/20 dark:to-red-800/20', 'border' => 'border-red-200 dark:border-red-700', 'text' => 'text-red-700 dark:text-red-300', 'textSmall' => 'text-red-600 dark:text-red-400', 'textBold' => 'text-red-900 dark:text-red-100', 'dot' => 'bg-red-500'],
                                        ['bg' => 'from-indigo-50 to-indigo-100 dark:from-indigo-900/20 dark:to-indigo-800/20', 'border' => 'border-indigo-200 dark:border-indigo-700', 'text' => 'text-indigo-700 dark:text-indigo-300', 'textSmall' => 'text-indigo-600 dark:text-indigo-400', 'textBold' => 'text-indigo-900 dark:text-indigo-100', 'dot' => 'bg-indigo-500']
                                    ];
                                ?>
                                
                                <?php $__currentLoopData = $registers->take(6); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $index => $register): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                    <?php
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
                                    ?>
                                    
                                    <div class="p-4 bg-gradient-to-r <?php echo e($colors['bg']); ?> rounded-lg border <?php echo e($colors['border']); ?>">
                                        <div class="flex items-center justify-between mb-2">
                                            <div class="flex items-center space-x-2">
                                                <div class="w-2 h-2 rounded-full <?php echo e($colors['dot']); ?>"></div>
                                                <span class="text-sm font-medium <?php echo e($colors['text']); ?>"><?php echo e($register->parameter_name); ?></span>
                                            </div>
                                            <span class="text-xs <?php echo e($colors['textSmall']); ?>">Reg: <?php echo e($register->register_address); ?></span>
                                        </div>
                                        <div class="text-xl font-bold <?php echo e($colors['textBold']); ?> mb-1">
                                            <?php echo e(number_format($value, 2)); ?> <?php echo e($register->unit); ?>

                                        </div>
                                        <div class="text-xs <?php echo e($colors['textSmall']); ?>">
                                            <?php echo e(ucfirst($register->data_type)); ?> | <?php echo e($register->notes ?? 'Input Register'); ?>

                                        </div>
                                    </div>
                                <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                            </div>
                        </div>
                        
                        
                        <div class="pt-4 border-t border-gray-200 dark:border-gray-600">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4">
                                    <div class="flex items-center space-x-2">
                                        <div class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></div>
                                        <span class="text-sm text-gray-600 dark:text-gray-400">Live Data</span>
                                    </div>
                                    <span class="text-sm text-gray-500 dark:text-gray-400">
                                        Last Update: <?php echo e($lastReading ? $lastReading->ts->format('M d, H:i:s') : 'No data'); ?>

                                    </span>
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                    Modbus TCP | Unit ID: 1
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-8">
                            <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('heroicon-o-exclamation-triangle'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(BladeUI\Icons\Components\Svg::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'w-12 h-12 mx-auto text-gray-400 mb-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
                            <h4 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Register Data</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">No recent readings available for this device</p>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); if ($__empty_1): ?>
                <div class="text-center py-12">
                    <?php if (isset($component)) { $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c = $component; } ?>
<?php if (isset($attributes)) { $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c = $attributes; } ?>
<?php $component = BladeUI\Icons\Components\Svg::resolve([] + (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag ? (array) $attributes->getIterator() : [])); ?>
<?php $component->withName('heroicon-o-device-phone-mobile'); ?>
<?php if ($component->shouldRender()): ?>
<?php $__env->startComponent($component->resolveView(), $component->data()); ?>
<?php if (isset($attributes) && $attributes instanceof Illuminate\View\ComponentAttributeBag && $constructor = (new ReflectionClass(BladeUI\Icons\Components\Svg::class))->getConstructor()): ?>
<?php $attributes = $attributes->except(collect($constructor->getParameters())->map->getName()->all()); ?>
<?php endif; ?>
<?php $component->withAttributes(['class' => 'w-12 h-12 mx-auto text-gray-400 mb-4']); ?>
<?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $attributes = $__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__attributesOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
<?php if (isset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c)): ?>
<?php $component = $__componentOriginal643fe1b47aec0b76658e1a0200b34b2c; ?>
<?php unset($__componentOriginal643fe1b47aec0b76658e1a0200b34b2c); ?>
<?php endif; ?>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">No Devices Found</h3>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        <?php if($gateway ?? null): ?>
                            No devices are configured for <?php echo e($gateway->name); ?>.
                        <?php else: ?>
                            No gateway selected or no devices configured.
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
     <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalee08b1367eba38734199cf7829b1d1e9)): ?>
<?php $attributes = $__attributesOriginalee08b1367eba38734199cf7829b1d1e9; ?>
<?php unset($__attributesOriginalee08b1367eba38734199cf7829b1d1e9); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalee08b1367eba38734199cf7829b1d1e9)): ?>
<?php $component = $__componentOriginalee08b1367eba38734199cf7829b1d1e9; ?>
<?php unset($__componentOriginalee08b1367eba38734199cf7829b1d1e9); ?>
<?php endif; ?>
 <?php echo $__env->renderComponent(); ?>
<?php endif; ?>
<?php if (isset($__attributesOriginalb525200bfa976483b4eaa0b7685c6e24)): ?>
<?php $attributes = $__attributesOriginalb525200bfa976483b4eaa0b7685c6e24; ?>
<?php unset($__attributesOriginalb525200bfa976483b4eaa0b7685c6e24); ?>
<?php endif; ?>
<?php if (isset($__componentOriginalb525200bfa976483b4eaa0b7685c6e24)): ?>
<?php $component = $__componentOriginalb525200bfa976483b4eaa0b7685c6e24; ?>
<?php unset($__componentOriginalb525200bfa976483b4eaa0b7685c6e24); ?>
<?php endif; ?>
<?php /**PATH D:\MBusFilamentPHPv2\energy-monitor\resources\views/filament/widgets/device-status-widget.blade.php ENDPATH**/ ?>