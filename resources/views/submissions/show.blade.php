@extends('layouts.navbar')
@section('back', route('submissions.index', $question->id))

@section('main-content')
<div class="d-flex flex-column" style="height: calc(100vh - 56px);">
    <!-- BARRA: quién envió y qué nota sacó -->
    <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom bg-white">
        <span class="fw-bold">{{ $submission->user->email }}</span>
        <span class="text-muted small">Envío #{{ $submission->id }}</span>
        <span class="badge text-bg-primary fs-6 ms-auto">Puntaje: {{ $submission->score }}%</span>
    </div>

    <div class="d-flex flex-grow-1" style="min-height: 0;">
        <!-- IZQUIERDA: enunciado y casos de prueba -->
        <div class="bg-light border-end p-3" style="width: 35%; overflow-y: auto;">
            <h4 class="fw-bold text-primary mb-3">{{ $question->title }}</h4>

            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="text-muted mb-2">Enunciado</h6>
                    <p class="small mb-0">{{ $question->statement }}</p>
                </div>
            </div>

            <button type="button" id="runCode" class="btn btn-success w-100 mb-3">
                Ejecutar código
            </button>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="text-secondary mb-0">Casos de prueba</h6>
                @if (!$unitests->isEmpty())
                <button class="btn btn-sm btn-success" id="runAllTests">Probar todos</button>
                @endif
            </div>

            @if ($unitests->isEmpty())
                <div class="alert alert-info">Esta pregunta no tiene tests configurados.</div>
            @else
                @foreach ($unitests as $unitest)
                    <div class="card mb-2 shadow-sm test-card" data-test-index="{{ $loop->index }}">
                        <div class="card-body p-2 small">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <strong>Caso #{{ $loop->iteration }}</strong>
                                <button class="btn btn-outline-primary btn-sm py-0 run-single-test"
                                    data-stdin="{{ $unitest->stdin }}"
                                    data-expected="{{ $unitest->expected_output }}">
                                    Ejecutar
                                </button>
                            </div>
                            <div class="row g-2">
                                <div class="col-6">
                                    Entrada
                                    <pre class="bg-white border rounded p-1 mb-1">{{ $unitest->stdin }}</pre>
                                </div>
                                <div class="col-6">
                                    Esperado
                                    <pre class="bg-white border rounded p-1 mb-1">{{ $unitest->expected_output }}</pre>
                                </div>
                            </div>
                            <strong>Resultado:</strong>
                            <span class="test-result text-secondary">Sin ejecutar</span>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

        @include('question._runner', ['code' => $submission->code ?? '', 'readonly' => true])
    </div>
</div>

<style>
.test-result.success {
    color: #28a745 !important;
    font-weight: bold;
}
.test-result.error {
    color: #dc3545 !important;
    font-weight: bold;
}
.test-card.passed {
    border-left: 4px solid #28a745;
}
.test-card.failed {
    border-left: 4px solid #dc3545;
}
</style>

<script>
document.querySelectorAll('.run-single-test').forEach(btn => {
    btn.addEventListener('click', async () => {
        const stdin = btn.dataset.stdin;
        const expected = btn.dataset.expected;
        const testCard = btn.closest('.test-card');
        const resultSpan = testCard.querySelector('.test-result');
        const code = window.mainModel.getValue();

        // Resetear estado visual
        resultSpan.textContent = 'Ejecutando...';
        resultSpan.classList.remove('success', 'error');
        testCard.classList.remove('passed', 'failed');

        // Deshabilitar boton temporalmente
        btn.disabled = true;
        const originalText = btn.textContent;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';

        try {
            const response = await fetch('{{ route("run-single-test") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    source_code: code,
                    language_id: {{ $question->language_id ?? 71 }},
                    question_id: {{ $question->id }},
                    stdin: stdin,
                    expected_output: expected
                })
            });

            const data = await response.json();

            if (!response.ok) {
                resultSpan.textContent = `Error: ${data.error || data.message}`;
                resultSpan.classList.add('error');
                testCard.classList.add('failed');
            } else if (data.passed) {
                resultSpan.textContent = `Correcto (${data.output})`;
                resultSpan.classList.add('success');
                testCard.classList.add('passed');
            } else {
                const stderr = data.stderr || data.compile_output;
                resultSpan.textContent = stderr
                    ? `Error: ${stderr}`
                    : `Incorrecto (Salida: ${data.output || 'vacio'})`;
                resultSpan.classList.add('error');
                testCard.classList.add('failed');
            }

        } catch (error) {
            resultSpan.textContent = 'Error al ejecutar test';
            resultSpan.classList.add('error');
            testCard.classList.add('failed');
            console.error(error);
        } finally {
            btn.disabled = false;
            btn.textContent = originalText;
        }
    });
});

document.getElementById('runAllTests')?.addEventListener('click', async () => {
    const code = window.mainModel.getValue();
    const runAllBtn = document.getElementById('runAllTests');

    // Deshabilitar boton mientras se ejecuta
    runAllBtn.disabled = true;
    runAllBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Ejecutando...';

    // Resetear todos los resultados
    document.querySelectorAll('.test-result').forEach(span => {
        span.textContent = 'Ejecutando...';
        span.classList.remove('success', 'error');
    });
    document.querySelectorAll('.test-card').forEach(card => {
        card.classList.remove('passed', 'failed');
    });

    try {
        const response = await fetch('{{ route("run-all-tests") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                source_code: code,
                language_id: {{ $question->language_id ?? 71 }},
                question_id: {{ $question->id }}
            })
        });

        if (!response.ok) {
            const errorText = await response.text();
            throw new Error(`HTTP error! status: ${response.status}, body: ${errorText}`);
        }

        const data = await response.json();

        data.results.forEach((result) => {
            const testCard = document.querySelector(`[data-test-index="${result.test - 1}"]`);
            if (testCard) {
                const resultSpan = testCard.querySelector('.test-result');

                if (result.passed) {
                    resultSpan.textContent = `Correcto (${result.output})`;
                    resultSpan.classList.add('success');
                    testCard.classList.add('passed');
                } else {
                    const errorMsg = result.error
                        ? `Error: ${result.error}`
                        : result.stderr
                        ? `Error: ${result.stderr}`
                        : `Incorrecto (Salida: ${result.output || 'vacio'})`;
                    resultSpan.textContent = errorMsg;
                    resultSpan.classList.add('error');
                    testCard.classList.add('failed');
                }
            }
        });

    } catch (error) {
        console.error(error);
        alert('Error al ejecutar los tests: ' + error.message);
    } finally {
        runAllBtn.disabled = false;
        runAllBtn.textContent = 'Probar todos';
    }
});
</script>
@endsection
