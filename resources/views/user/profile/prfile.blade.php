@extends('user.dashboard')

@section('page-key', 'settings')
@section('page-title', 'تنظیمات پروفایل')

@section('content')
<main class="content" id="main-content">
  <div class="page-intro anim">
    <div>
      <h2>تنظیمات حساب</h2>
      <p>اطلاعات پروفایل و امنیت حساب خود را مدیریت کنید.</p>
    </div>
  </div>

  <div class="row g-3">
    <div class="col-lg-12">
      <section class="panel form-card anim" style="--delay: .05s">
        <div class="form-section-title"><i class="bi bi-person-circle"></i> اطلاعات پروفایل</div>
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data">
          @csrf
          @method('PATCH')
          <div class="d-flex align-items-center gap-3 flex-wrap mb-4">
            @php($initials = mb_substr($user->name, 0, 1).mb_substr($user->lastname ?? '', 0, 1))
            <span class="avatar avatar-gradient avatar-lg profile-photo-preview" style="width:64px;height:64px;font-size:1.05rem;{{ $user->photo ? 'background-image:url('.(str_starts_with($user->photo, 'assets/img/profile/') ? asset($user->photo) : \Illuminate\Support\Facades\Storage::disk('public')->url($user->photo)).');background-size:cover;background-position:center;color:transparent;' : '' }}">{{ $initials }}</span>
            <div class="flex-grow-1"><strong style="font-size:.9rem">عکس پروفایل</strong></div>
            <div>
              <input type="file" id="photo" name="photo" accept="image/png,image/jpeg" class="d-none">
              <button class="btn btn-soft btn-sm" type="button" onclick="document.getElementById('photo').click()"><i class="bi bi-camera me-1"></i> انتخاب عکس</button>
            </div>
            @error('photo')<div class="text-danger small w-100">{{ $message }}</div>@enderror
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label" for="name">نام</label>
              <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="255" autocomplete="name">
              @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
              <label class="form-label" for="lastname">تخلص</label>
              <input type="text" class="form-control @error('lastname') is-invalid @enderror" id="lastname" name="lastname" value="{{ old('lastname', $user->lastname) }}" required maxlength="255" autocomplete="family-name">
              @error('lastname')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
              <label class="form-label" for="email">نشانی ایمیل</label>
              <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="255" autocomplete="email">
              @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
          </div>
          <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-gradient"><i class="bi bi-check2 me-1"></i> ذخیره تغییرات</button>
          </div>
        </form>
      </section>

      <section class="panel form-card anim" style="--delay: .2s">
        <div class="form-section-title"><i class="bi bi-shield-lock"></i> امنیت</div>
        <form method="POST" action="{{ route('password.update') }}">
          @csrf
          @method('PUT')
          <div class="row g-3">
            <div class="col-12">
              <label class="form-label" for="current_password">رمز عبور فعلی</label>
              <input type="password" class="form-control @error('current_password', 'updatePassword') is-invalid @enderror" id="current_password" name="current_password" autocomplete="current-password" required>
              @error('current_password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
              <label class="form-label" for="password">رمز عبور جدید</label>
              <input type="password" class="form-control @error('password', 'updatePassword') is-invalid @enderror" id="password" name="password" minlength="8" autocomplete="new-password" required>
              @error('password', 'updatePassword')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
              <label class="form-label" for="password_confirmation">تکرار رمز عبور جدید</label>
              <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" minlength="8" autocomplete="new-password" required>
            </div>
          </div>
          <div class="d-flex justify-content-end mt-3">
            <button type="submit" class="btn btn-soft"><i class="bi bi-key me-1"></i> به‌روزرسانی رمز عبور</button>
          </div>
        </form>
      </section>
    </div>
  </div>
</main>
<script>
  document.getElementById('photo')?.addEventListener('change', function () {
    const file = this.files && this.files[0];
    if (!file) return;
    const preview = document.querySelector('.profile-photo-preview');
    if (!preview) return;
    const imageUrl = URL.createObjectURL(file);
    preview.style.backgroundImage = 'url(' + imageUrl + ')';
    preview.style.backgroundSize = 'cover';
    preview.style.backgroundPosition = 'center';
    preview.style.color = 'transparent';
  });
</script>
@endsection
