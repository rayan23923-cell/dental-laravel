@extends('licensing.layout')

@section('title', 'الجامعات')

@section('content')
    <h1>الجامعات</h1>
    <p class="muted" style="margin: 0 0 16px;">
        آخر نسخة أوفلاين على الاستضافة:
        @if ($latest) <b class="ltr">{{ $latest['build'] }}</b> @else لا توجد بعد @endif
    </p>

    <div class="card">
        <h2>إضافة جامعة</h2>
        <form method="POST" action="{{ route('licensing.universities.store') }}" class="row">
            @csrf
            <label>اسم الجامعة <input name="name" value="{{ old('name') }}" required></label>
            <label>جهة الاتصال <input name="contact" value="{{ old('contact') }}" placeholder="اسم أو رقم هاتف"></label>
            <label style="flex: 0 1 150px;">عدد الأجهزة <input type="number" name="max_devices" value="{{ old('max_devices') }}" min="1" placeholder="بلا حد"></label>
            <label>ملاحظات <input name="notes" value="{{ old('notes') }}"></label>
            <button class="btn-primary" type="submit">إضافة</button>
        </form>
        @error('name') <div class="error">{{ $message }}</div> @enderror
        @error('max_devices') <div class="error">{{ $message }}</div> @enderror
    </div>

    <div class="card">
        @if ($universities->isEmpty())
            <p class="muted">لا توجد جامعات بعد.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>الجامعة</th><th>الرموز</th><th>حواسيب مفعّلة</th><th>العيادات / FileNest / الامتحانات / الطلبة / تاب هوست</th><th>الحد المسموح</th><th>رموز غير مستخدمة</th><th>موقوفة</th><th>آخر اتصال</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($universities as $u)
                            <tr>
                                <td><a href="{{ route('licensing.universities.show', $u) }}"><b>{{ $u->name }}</b></a>
                                    @if ($u->contact) <div class="muted">{{ $u->contact }}</div> @endif</td>
                                <td>{{ $u->licenses_count }}</td>
                                <td>{{ $u->used_count }}</td>
                                <td class="ltr">{{ $u->dental_active_count }} / {{ $u->filenest_active_count }} / {{ $u->exams_active_count }} / {{ $u->sis_active_count }} / {{ $u->clinichost_active_count }}</td>
                                <td>@if ($u->max_devices)
                                        <span class="tag {{ $u->active_count >= $u->max_devices ? 'red' : 'green' }} ltr">{{ $u->active_count }} / {{ $u->max_devices }}</span>
                                    @else <span class="muted">بلا حد</span> @endif</td>
                                <td>{{ $u->licenses_count - $u->used_count }}</td>
                                <td>{{ $u->revoked_count }}</td>
                                <td class="muted">{{ $u->licenses_max_last_seen_at ? \Illuminate\Support\Carbon::parse($u->licenses_max_last_seen_at)->locale('ar')->diffForHumans() : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
