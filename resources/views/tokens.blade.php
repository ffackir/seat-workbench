@extends('web::layouts.grids.12')
@section('title', 'EVE Workbench')
@section('full')
<div class="card"><div class="card-header"><h3>EVE Workbench · синхронизация</h3></div><div class="card-body">
<p>Токен подключает ваши компьютеры к этому аккаунту SeAT. Он не передаёт в Workbench токены EVE SSO. Персонажи должны быть заранее привязаны к вашему аккаунту SeAT.</p>
@if($plain)
<div class="alert alert-warning">Скопируйте токен в Workbench. Он показан один раз.</div>
<input class="form-control" aria-label="Токен Workbench" readonly value="{{ $plain }}" autocomplete="off" spellcheck="false">
@endif
@if($errors->any())<div class="alert alert-danger">Проверьте название устройства и согласие на передачу данных.</div>@endif
<form method="post" action="{{ route('workbench.tokens.create') }}">@csrf
<label>Название компьютера<input class="form-control" name="label" maxlength="80" required></label>
<p><label><input type="checkbox" name="consent" value="1" required> Разрешаю загрузить в Workbench список моих персонажей.</label></p>
<p><label><input type="checkbox" name="data" value="1" checked> Имущество, чертежи, навыки, очередь, задания, корабли и местоположение из кэша SeAT.</label></p>
@if(config('workbench.shared_work'))<p><label><input type="checkbox" name="work" value="1" checked> Обмен сводками работ между моими компьютерами.</label></p>@endif
@if(config('workbench.intel_alliance_id'))<p><label><input type="checkbox" name="intel" value="1"> Интел между моими компьютерами при разрешённом доступе по стендингу.</label></p>@endif
<p>Срок токена: {{ config('workbench.token_days') }} дней. Его можно отозвать ниже.</p><button class="btn btn-primary">Создать токен</button></form>
</div></div>
<div class="card"><div class="card-header">Мои подключения</div><div class="card-body"><table class="table"><thead><tr><th>Компьютер</th><th>Срок</th><th>Состояние</th><th></th></tr></thead><tbody>
@foreach($tokens as $token)<tr><td>{{ $token->label }}</td><td>{{ $token->expires_at }}</td><td>{{ $token->revoked_at ? 'Отозван' : ($token->expires_at->isPast() ? 'Истёк' : 'Активен') }}</td><td>@if(!$token->revoked_at)<form method="post" action="{{ route('workbench.tokens.revoke', $token->id) }}">@csrf<button class="btn btn-outline-danger">Отозвать</button></form>@endif</td></tr>@endforeach
</tbody></table></div></div>
@endsection
