@if ($errors->any())
    <div class="alert alert-danger d-flex align-items-start p-5 mb-6">
        <i class="fa fa-exclamation-circle fs-2 text-danger me-3 mt-1"></i>
        <div>
            @foreach ($errors->all() as $error)
                <div>{{ $error }}</div>
            @endforeach
        </div>
    </div>
@endif
