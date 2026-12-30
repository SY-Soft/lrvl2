<div @if(!app()->environment('local')) wire:poll.2s @endif>
    @if($operation)
        <div class="container py-3">
            <div class="card border-primary shadow-sm">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <strong>
                            <i class="bi bi-arrow-repeat"></i>
                            Обновление цен товаров
                        </strong>

                        <span class="badge bg-warning text-dark">
                            Выполняется
                        </span>
                    </div>

                    <div class="d-flex justify-content-between small mb-1">
                        <span>
                            Обработано:
                            {{ $operation->processed + $operation->failed }}
                            из {{ $operation->total }}
                        </span>

                        <strong>{{ $progress }}%</strong>
                    </div>

                    <div class="progress" style="height: 8px;">
                        <div
                            class="progress-bar progress-bar-striped progress-bar-animated"
                            role="progressbar"
                            style="width: {{ $progress }}%"
                        ></div>
                    </div>
{{--
                    <div class="d-flex gap-3 mt-2 small">
                        <span class="text-success">
                            Успешно: {{ $operation->processed }}
                        </span>

                        <span class="text-danger">
                            Ошибок: {{ $operation->failed }}
                        </span>
                    </div>
--}}
                </div>
            </div>
        </div>
    @endif
</div>
