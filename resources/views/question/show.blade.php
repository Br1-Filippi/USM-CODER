@extends('layouts.navbar')
@section('back', route('tests.show', $test_id))

@section('main-content')
<div class="d-flex" style="height: calc(100vh - 56px); width: 100%;">
    <!-- COLUMNA IZQUIERDA: Info y Acciones -->
    <div class="bg-light border-end p-3 d-flex flex-column" style="width: 35%; overflow-y: auto;">
        <h4 class="fw-bold text-primary mb-3">{{ $question->title }}</h4>

        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <h6 class="text-muted mb-2">Enunciado</h6>
                <p class="small mb-0">{{ $question->statement }}</p>
            </div>
        </div>

        <div class="mt-auto">
            <h6 class="text-secondary mb-2">Acciones</h6>
            <button type="button" id="runCode" class="btn btn-success w-100 mb-2">
                Ejecutar Codigo
            </button>
            <button type="button" id="sendAnswer" class="btn btn-primary w-100">
                Enviar Respuesta
            </button>
        </div>
        <div class="d-flex justify-content-between align-items-center py-2 border-bottom bg-white">
            <div>
                @if($previousQuestion)
                    <a href="{{ route('questions.show', ['test_id' => $test_id, 'question_id' => $previousQuestion->id]) }}" class="btn btn-sm btn-outline-secondary">
                        ← Pregunta Anterior
                    </a>
                @endif
            </div>

            <div>
                @if($nextQuestion)
                    <a href="{{ route('questions.show', ['test_id' => $test_id, 'question_id' => $nextQuestion->id]) }}" class="btn btn-sm btn-outline-primary">
                        Siguiente Pregunta→
                    </a>
                @endif
            </div>
        </div>
    </div>

    @include('question._runner', ['code' => $question->starting_code ?? '// Responde aca tu pregunta!!', 'readonly' => false])
</div>

<script>
// "Enviar Respuesta" — la corrección SIEMPRE pasa por Judge0 (autoridad de notas),
// en ambos modos.
document.getElementById('sendAnswer').addEventListener('click', async () => {
    const code = window.mainModel.getValue();
    const questionId = {{ $question->id }};

    try {
        const response = await fetch(`/question/${questionId}/submit`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
            body: JSON.stringify({
                source_code: code,
                language_id: {{ $question->language_id ?? 71 }}
            }),
        });

        const data = await response.json();

        if (response.ok) {
            alert('Código enviado correctamente');
        } else {
            alert(`Error: ${data.message || data.error}`);
        }
    } catch (error) {
        alert('Error en la solicitud al servidor');
        console.error(error);
    }
});
</script>
@endsection
