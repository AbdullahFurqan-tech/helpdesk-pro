<div class="space-y-4">
    {{-- Original request --}}
    <x-panel :title="__('Original request')">
        <div class="flex gap-3">
            <x-avatar :user="$ticket->requester" size="lg" />

            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-baseline gap-2">
                    <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $ticket->requester?->name }}</p>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $ticket->created_at->format('M j, Y · H:i') }}</p>
                </div>

                <div class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $ticket->description }}</div>

                @php $originalAttachments = $ticket->attachments->whereNull('ticket_reply_id'); @endphp

                @if ($originalAttachments->isNotEmpty())
                    <ul class="mt-3 space-y-1.5">
                        @foreach ($originalAttachments as $attachment)
                            <li class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-xs dark:border-slate-700" wire:key="original-attachment-{{ $attachment->id }}">
                                <x-nav-icon name="paperclip" class="h-3.5 w-3.5 shrink-0 text-slate-400" />

                                <a href="{{ route('tickets.attachments.download', [$ticket, $attachment]) }}" class="truncate font-medium text-indigo-600 hover:underline dark:text-indigo-300">
                                    {{ $attachment->file_name }}
                                </a>

                                <span class="ms-auto shrink-0 text-slate-400 dark:text-slate-500">{{ number_format($attachment->file_size / 1024) }} KB</span>

                                @can('deleteAttachment', [$ticket, $attachment])
                                    <button
                                        type="button"
                                        wire:click="deleteAttachment({{ $attachment->id }})"
                                        wire:confirm="{{ __('Remove this attachment?') }}"
                                        class="shrink-0 rounded px-1.5 py-0.5 text-[11px] font-semibold text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                    >
                                        {{ __('Remove') }}
                                    </button>
                                @endcan
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </x-panel>

    {{-- Conversation --}}
    <x-panel :title="__('Conversation')" :description="trans_choice(':count reply|:count replies', $replies->count())" :padded="false">
        @if ($replies->isEmpty())
            <div class="p-5">
                <x-empty-state
                    icon="mail"
                    :title="__('No replies yet')"
                    :description="__('The conversation will appear here once someone responds.')"
                />
            </div>
        @else
            <ul class="divide-y divide-slate-100 dark:divide-slate-800">
                @foreach ($replies as $reply)
                    @php $isStaff = $reply->author && $reply->author->canManageTickets(); @endphp

                    <li class="px-5 py-4 {{ $reply->is_internal ? 'bg-amber-50/60 dark:bg-amber-500/[0.06]' : '' }}" wire:key="reply-{{ $reply->id }}">
                        <div class="flex gap-3">
                            <x-avatar :user="$reply->author" size="md" />

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-semibold text-slate-900 dark:text-white">
                                        {{ $reply->author?->name ?? __('Deleted user') }}
                                    </p>

                                    @if ($isStaff)
                                        <span class="rounded bg-indigo-50 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                                            {{ __('Staff') }}
                                        </span>
                                    @endif

                                    @if ($reply->is_internal)
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                                            {{ __('Internal note') }}
                                        </span>
                                    @endif

                                    <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ $reply->created_at->format('M j, Y · H:i') }}</span>
                                </div>

                                <div class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $reply->body }}</div>

                                @if ($reply->attachments->isNotEmpty())
                                    <ul class="mt-2 flex flex-wrap gap-1.5">
                                        @foreach ($reply->attachments as $attachment)
                                            <li class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] dark:border-slate-700" wire:key="reply-attachment-{{ $attachment->id }}">
                                                <x-nav-icon name="paperclip" class="h-3 w-3 shrink-0 text-slate-400" />

                                                <a href="{{ route('tickets.attachments.download', [$ticket, $attachment]) }}" class="text-slate-600 hover:underline dark:text-slate-300">
                                                    {{ $attachment->file_name }}
                                                </a>

                                                @can('deleteAttachment', [$ticket, $attachment])
                                                    <button
                                                        type="button"
                                                        wire:click="deleteAttachment({{ $attachment->id }})"
                                                        wire:confirm="{{ __('Remove this attachment?') }}"
                                                        class="rounded px-1 text-rose-600 transition hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"
                                                        title="{{ __('Remove attachment') }}"
                                                    >
                                                        <span class="sr-only">{{ __('Remove attachment') }}</span>
                                                        <span aria-hidden="true">&times;</span>
                                                    </button>
                                                @endcan
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Composer --}}
        @if (! $canReply)
            <div class="border-t border-slate-100 px-5 py-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                {{ __('You do not have permission to reply to this ticket.') }}
            </div>
        @elseif ($ticket->isClosed())
            <div class="border-t border-slate-100 px-5 py-4 text-xs text-slate-500 dark:border-slate-800 dark:text-slate-400">
                {{ __('This ticket is closed. Reopen it to continue the conversation.') }}
            </div>
        @else
            <form
                wire:submit="save"
                class="space-y-3 border-t border-slate-100 bg-slate-50/50 px-5 py-4 dark:border-slate-800 dark:bg-slate-800/30"
            >
                <div class="flex items-center gap-2">
                    <x-avatar :user="auth()->user()" size="sm" />

                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">
                        {{ $is_internal ? __('Internal note') : __('Add a reply') }}
                    </p>

                    @if ($is_internal)
                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-700 dark:bg-amber-500/15 dark:text-amber-300">
                            {{ __('Hidden from the requester') }}
                        </span>
                    @endif
                </div>

                <textarea
                    wire:model="body"
                    rows="4"
                    maxlength="5000"
                    placeholder="{{ $canInternal ? __('Write a reply to the requester, or switch to an internal note.') : __('Add any detail that will help us solve this.') }}"
                    class="w-full rounded-lg border-slate-200 bg-white text-sm leading-relaxed text-slate-800 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:border-indigo-400 focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                ></textarea>

                @error('body')
                    <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror

                @if (count($attachments) > 0)
                    <ul class="flex flex-wrap gap-1.5">
                        @foreach ($attachments as $file)
                            <li class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-[11px] text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                <x-nav-icon name="paperclip" class="h-3 w-3 text-slate-400" />
                                <span class="max-w-[16rem] truncate">{{ $file->getClientOriginalName() }}</span>
                                <span class="text-slate-400 dark:text-slate-500">{{ number_format($file->getSize() / 1024) }} KB</span>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @error('attachments')
                    <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror

                @foreach ($errors->get('attachments.*') as $messages)
                    @foreach ((array) $messages as $message)
                        <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @endforeach
                @endforeach

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <label class="inline-flex cursor-pointer items-center gap-1.5 text-xs text-slate-600 dark:text-slate-400">
                            <x-nav-icon name="paperclip" class="h-3.5 w-3.5" />

                            <input
                                type="file"
                                wire:model="attachments"
                                multiple
                                accept=".{{ implode(',.', $mimes) }}"
                                class="w-44 text-[11px] text-slate-500 file:me-2 file:rounded file:border-0 file:bg-slate-200 file:px-2 file:py-1 file:text-[11px] file:font-semibold dark:text-slate-400 dark:file:bg-slate-700 dark:file:text-slate-200"
                            >

                            <span wire:loading wire:target="attachments" class="text-[11px] text-slate-500 dark:text-slate-400">
                                {{ __('Uploading…') }}
                            </span>
                        </label>

                        @if ($canInternal)
                            <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-md border border-amber-200 bg-amber-50 px-2 py-1 text-[11px] font-medium text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                                <input type="checkbox" wire:model.live="is_internal" class="rounded border-amber-300 text-amber-600 focus:ring-amber-500">
                                {{ __('Internal note (hidden from the requester)') }}
                            </label>
                        @endif
                    </div>

                    <button
                        type="submit"
                        wire:loading.attr="disabled"
                        wire:target="save,attachments"
                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm shadow-indigo-600/20 transition hover:bg-indigo-500 disabled:opacity-60"
                    >
                        <x-nav-icon name="mail" class="h-3.5 w-3.5" />
                        <span wire:loading.remove wire:target="save">{{ __('Send reply') }}</span>
                        <span wire:loading wire:target="save">{{ __('Sending…') }}</span>
                    </button>
                </div>

                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ trans_choice('Up to :count file per reply|Up to :count files per reply', $maxFiles, ['count' => $maxFiles]) }},
                    {{ __(':size MB each', ['size' => $maxMegabytes]) }}.
                    {{ __('Allowed: :types.', ['types' => implode(', ', $mimes)]) }}
                </p>

                @if ($feedback)
                    <p class="rounded-lg bg-emerald-50 px-3 py-2 text-[11px] font-medium text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300">
                        {{ $feedback }}
                    </p>
                @endif
            </form>
        @endif
    </x-panel>
</div>
