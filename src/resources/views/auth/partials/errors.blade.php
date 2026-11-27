@if ($errors->any())
    <div class="cp-form-errors" role="alert" tabindex="-1" data-form-errors>
        <strong>Vui lòng kiểm tra lại thông tin:</strong>
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
