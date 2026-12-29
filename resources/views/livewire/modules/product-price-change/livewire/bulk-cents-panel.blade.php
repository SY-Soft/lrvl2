<div
    class="card shadow-sm mb-4 lw-no-global-loader"
    @if(!app()->environment('local') && $this->isRunning())
        wire:poll.1s="processBatch"
    @endif
>
    <div class="card-body">

        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="fw-semibold text-primary">
            @if(app()->environment('local'))
                Демонстрация Redis Queue, фоновых задач и WebSocket (на главной)
            @else
                Демонстрация Redis Queue, фоновых задач и WebSocket (на главной) <span class="text-muted small">
                (на этом хостинге — пакетная обработка + Livewire)</span>
            @endif
        </div>
            @if($this->isRunning())
                <span class="badge bg-warning text-dark">
                    Выполняется
                </span>
            @else
                <span class="badge bg-success">
                    Готово
                </span>
            @endif
        </div>

        <div class="d-flex align-items-center gap-2 flex-wrap">

            <div>Цена</div>

            <select
                wire:model="cents"
                class="form-select form-select-sm w-auto"
                @disabled($this->isRunning())
            >
                <option value="0">.00</option>
                <option value="25">.25</option>
                <option value="50">.50</option>
                <option value="75">.75</option>
            </select>

            <div>коп.</div>

            <button
                wire:click="apply"
                wire:loading.attr="disabled"
                class="btn btn-primary btn-sm"
                @disabled($this->isRunning())
            >
                @if($this->isRunning())
                    <span class="spinner-border spinner-border-sm me-1"></span>
                    Выполняется...
                @else
                    Применить ко всем
                @endif
            </button>

            @if($this->isRunning())
                <button
                    wire:click="createError"
                    wire:loading.attr="disabled"
                    class="btn btn-danger btn-sm"
                >
                    Создать ошибку
                </button>
            @endif

        </div>

        <div class="mt-2 text-muted small">
            Дробная часть цены всех товаров будет установлена в соответствии с выбранным значением.
        </div>

        @if($this->isRunning())
            <div class="mt-3">

                <div class="d-flex justify-content-between small text-muted mb-1">
                    <span>
                        Обработано:
                        {{ ($this->operation?->processed ?? 0) + ($this->operation?->failed ?? 0) }}
                        из
                        {{ $this->operation?->total ?? 0 }}
                    </span>

                    <span>
                        {{ $this->progress }}%
                    </span>
                </div>

                <div class="progress" style="height: 8px;">
                    <div
                        class="progress-bar progress-bar-striped progress-bar-animated"
                        role="progressbar"
                        style="width: {{ $this->progress }}%"
                    ></div>
                </div>

            </div>
        @endif

        @if($this->operation && ! $this->isRunning())
            @php
                $operation = $this->operation->fresh();
            @endphp

            <div class="mt-4 pt-3 border-top">

                <div class="fw-semibold mb-2">
                    Обновление завершено
                </div>

                <div>
                    Всего:
                    <strong>{{ $operation?->total ?? 0 }}</strong>
                </div>

                <div class="text-success">
                    Успешно:
                    <strong>{{ $operation?->processed ?? 0 }}</strong>
                </div>

                <div class="{{ ($operation?->failed ?? 0) > 0 ? 'text-danger' : 'text-muted' }}">
                    С ошибкой:
                    <strong>{{ $operation?->failed ?? 0 }}</strong>
                </div>

                @if($this->failedItems->isNotEmpty())
                    <div class="mt-3">

                        <div class="fw-semibold text-danger mb-2">
                            Товары с ошибкой:
                        </div>

                        <ul class="mb-0">
                            @foreach($this->failedItems as $item)
                                <li>
                                    #{{ $item->product_id }}
                                    — {{ $item->product?->name ?? 'Товар удалён' }}

                                    @if($item->error)
                                        <div class="small text-muted">
                                            {{ $item->error }}
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                    </div>
                @endif

            </div>
        @endif
        <p class="mt-3">
            <a
                href="#"
                wire:click.prevent="togglePlannedErrors"
                class="@if(! $showPlannedErrors) collapsed @endif @if($this->isRunning()) d-none @endif"
                aria-expanded="{{ $showPlannedErrors ? 'true' : 'false' }}"
            >
                Запланированные ошибки >>>
            </a>
        </p>
        <div class="collapse @if($showPlannedErrors) show @endif @if($this->isRunning()) d-none @endif">
            <div class="card card-body">
                <p>
                    Для эмуляции и проверки обработки ошибок – перечислите ID’s товаров на которых при обновлении цены
                    будет эмулирована ошибка, и ID’s товаров у которых со второй попытки цена обновится. Через запятую.
                </p>
                <p>
                    Настройки предназначены для демонстрации и тестирования обработки ошибок.
                </p>
                <ul>
                    <li>ID товаров с ошибкой — для этих товаров при обновлении цены будет искусственно вызвана ошибка.
                    </li>
                    <li>ID товаров с успешным повтором — для этих товаров первая попытка завершится ошибкой, а повторная
                        обработка будет успешной.
                    </li>
                </ul>
                <p>
                    ID товаров указываются через запятую.
                </p>

                <div class="row">
                    <div class="col-auto">
                        <label for="inputIDerror" class="col-form-label">ID's товаров с генерируемой ошибкой</label>
                        <input
                            type="text"
                            id="inputIDerror"
                            class="form-control"
                            wire:model="errorProductIds"
                            placeholder="75, 76, 77"
                        >
                    </div>
                    <div class="col-auto">
                        <label for="inputIDdone" class="col-form-label">ID's товаров с исправленной ошибкой</label>
                        <input
                            type="text"
                            id="inputIDdone"
                            class="form-control"
                            wire:model="fixedErrorProductIds"
                            placeholder="77"
                        >
                    </div>
                </div>

            </div>
        </div>

    </div>
</div>
