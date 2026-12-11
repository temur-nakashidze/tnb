 @props(['icon' => null, 'value' => 000, 'title' => null, 'subtitle' => null, 'color' => 'neutral'])

 <flux:card variant="filled" class="col-span-1" size="sm">
     <div class="space-y-2 flex flex-col justify-start  h-full">
         <div class="flex items-start justify-between h-6">
             @if ($title)
                 <div>
                     {{ $title }}
                 </div>
             @endif

             @if ($icon)
                 {{ $icon }}
             @endif
         </div>
         <div class="space-y-0">
             <flux:text class="font-semibold! font-mono text-3xl" color="{{ $color }}">{{ $value }}
             </flux:text>
             @if ($subtitle)
                 {{ $subtitle }}
             @endif
         </div>
     </div>
 </flux:card>
