@section('content')
    <div class="input-group mt-2">
        <label for="wpsp_lite_phone">
            Phone:
            <input type="text" id="wpsp_lite_phone" name="wpsp_lite_phone" class="w-100 mt-1" value="{{ get_user_meta($user->ID, 'wpsp_lite_phone', true) }}"/>
        </label>
    </div>
@endsection