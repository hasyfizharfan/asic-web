{{-- Ajakan gabung grup peserta: hanya untuk peserta resmi ($group dari CommunicationChannel::groupFor). Setelah diklik, ajakan mengecil di kunjungan berikutnya. --}}
@if($group)
@php $gt = trans('asic-participant.portal.group'); $wa = $group->jenis_kanal === 'WhatsApp'; @endphp
<section x-data="{ key: 'asic-grup-{{ $group->id_channel }}', joined: false, init() { try { this.joined = localStorage.getItem(this.key) === '1' } catch (e) {} }, mark() { try { localStorage.setItem(this.key, '1') } catch (e) {} } }"
    class="flex flex-col gap-4 rounded-2xl border border-[#15803D]/40 bg-[#E9F6EE] p-5 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex items-center gap-4">
        <span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-[#15803D] text-white">@if($wa)@include('partials.whatsapp-icon', ['class' => 'h-6 w-6'])@else<span class="material-symbols-outlined" aria-hidden="true">group</span>@endif</span>
        <div><h2 class="text-xl font-bold leading-tight">{{ $gt['title'] }}</h2><p x-show="! joined" class="mt-0.5 text-[16px] text-on-surface-variant">{{ $gt['body'] }}</p></div>
    </div>
    <a href="{{ $group->url }}" target="_blank" rel="noopener noreferrer" @click="mark()" class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl px-6 text-[16px] font-bold" :class="joined ? 'border border-[#15803D] text-[#15803D]' : 'bg-[#15803D] text-white hover:bg-[#126c34]'"><span x-text="joined ? @js($gt['open']) : @js($wa ? $gt['join_wa'] : $gt['join'])">{{ $wa ? $gt['join_wa'] : $gt['join'] }}</span><span class="material-symbols-outlined text-[20px]" aria-hidden="true">open_in_new</span></a>
</section>
@endif
