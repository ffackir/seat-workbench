@extends('web::layouts.grids.12')
@section('title', 'EVE Workbench')
@section('full')
<div class="card"><div class="card-header"><h3>EVE Workbench · синхронизация</h3></div><div class="card-body">
<p>Токен подключает ваши компьютеры к этому аккаунту SeAT. Он не передаёт в Workbench токены EVE SSO. Персонажи должны быть заранее привязаны к вашему аккаунту SeAT.</p>
@if(auth()->user()->isAdmin())<p><a href="{{ route('workbench.admin.tokens') }}">Управление всеми подключениями · администратор SeAT</a></p>@endif
<p><a href="{{ route('workbench.invitations') }}">Совместные работы · приглашения корпорации и альянса</a></p>
@if($plain)
<div class="alert alert-warning">Скопируйте токен в Workbench. Он показан один раз.</div>
<input class="form-control" aria-label="Токен Workbench" readonly value="{{ $plain }}" autocomplete="off" spellcheck="false">
@if($connectUrl)<p class="mt-3"><a class="btn btn-primary" href="{{ $connectUrl }}" target="_blank" rel="noopener noreferrer">Подключить Workbench</a></p><p>Сначала запустите программу Workbench. Ссылка действует две минуты и используется один раз. В ней нет самого токена. Поддержка ссылки требуется в Workbench 0.19.0 или новее.</p>@endif
@endif
@if($errors->any())<div class="alert alert-danger">Проверьте название устройства и согласие на передачу данных.</div>@endif
<form method="post" action="{{ route('workbench.tokens.create') }}">@csrf
<label>Название компьютера<input class="form-control" name="label" maxlength="80" required></label>
<p><label><input type="checkbox" name="consent" value="1" required> Разрешаю загрузить в Workbench список моих персонажей.</label></p>
<p><label><input type="checkbox" name="data" value="1" checked> Имущество, чертежи, навыки, очередь, задания, корабли и местоположение из кэша SeAT.</label></p>
@if(config('workbench.shared_work'))<p><label><input type="checkbox" name="work" value="1" checked> Личные работы между моими компьютерами и совместные работы по приглашению.</label></p>@endif
@if(config('workbench.intel_alliance_id'))<p><label><input type="checkbox" name="intel" value="1"> Общий интел альянса · доступ по корпорации, альянсу и стендингу.</label></p>@endif
<p>Авторизация без срока действия. Контрольный пилот: {{ auth()->user()->main_character?->name ?? 'Выберите основного пилота в SeAT' }}. При смене его корпорации или отвязке от аккаунта подключение автоматически отзывается. Корпорация проверяется при обращении программы, кэш проверки — до 5 минут. Если ESI недоступен, доступ временно закрывается.</p><p>Вы или администратор SeAT можете отозвать подключение в любой момент.</p><button class="btn btn-primary">Создать токен</button></form>
</div></div>
<div class="card"><div class="card-header">Мои подключения</div><div class="card-body"><table class="table"><thead><tr><th>Компьютер</th><th>Срок</th><th>Состояние</th><th></th></tr></thead><tbody>
@foreach($tokens as $token)<tr><td>{{ $token->label }}</td><td>{{ $token->expires_at ?? 'Бессрочно' }}</td><td>{{ $token->revoked_at ? 'Отозван' : ($token->expires_at?->isPast() ? 'Истёк' : 'Активен') }}</td><td>@if(!$token->revoked_at)<form method="post" action="{{ route('workbench.tokens.revoke', $token->id) }}">@csrf<button class="btn btn-outline-danger">Отозвать</button></form>@endif</td></tr>@endforeach
</tbody></table></div></div>
@endsection
