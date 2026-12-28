@if(session('status'))<p class="profile-alert" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div class="profile-alert" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
