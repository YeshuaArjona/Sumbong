@extends('layouts.app')

@section('title', 'File a Complaint')
@section('subtitle', 'Tell us what is wrong and where. Photos help our responders a lot.')

@section('content')
    <div class="details-grid">
        <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data" class="card" novalidate>
            @csrf

            <div class="form-grid">
                <div class="field field--full">
                    <label for="category_Code">Category</label>
                    <select id="category_Code" name="category_Code" required>
                        <option value="" disabled {{ old('category_Code') ? '' : 'selected' }}>Select a category</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->category_Code }}" @selected(old('category_Code') === $cat->category_Code)>{{ $cat->category_Name }}</option>
                        @endforeach
                    </select>
                    @error('category_Code') <span class="field__error">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="description">Description <small class="muted"><span id="descCount">0</span>/255</small></label>
                    <textarea id="description" name="description" rows="5" maxlength="255" placeholder="Describe the problem, for example: a large pothole in front of the elementary school" required>{{ old('description') }}</textarea>
                    @error('description') <span class="field__error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="location">Location</label>
                    <input id="location" type="text" name="location" value="{{ old('location') }}" maxlength="128" placeholder="Street, purok or area" required>
                    @error('location') <span class="field__error">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="landmark">Nearby landmark <small class="muted">(optional)</small></label>
                    <input id="landmark" type="text" name="landmark" value="{{ old('landmark') }}" maxlength="64" placeholder="e.g. beside the barangay hall">
                    @error('landmark') <span class="field__error">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="attachments">Photos or files <small class="muted">(optional)</small></label>
                    <label class="dropzone" for="attachments">
                        <x-icon name="upload" :size="28" />
                        <strong>Click to add photos or files</strong>
                        <span>JPG, PNG, WEBP or PDF. Up to 5 files, 10 MB max each.</span>
                        <em id="fileNames"></em>
                    </label>
                    <input id="attachments" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="sr-only">
                    @error('attachments') <span class="field__error">{{ $message }}</span> @enderror
                    @foreach ($errors->get('attachments.*') as $messages)
                        @foreach ($messages as $message)
                            <span class="field__error">{{ $message }}</span>
                        @endforeach
                    @endforeach
                </div>
            </div>

            <div class="form-actions">
                <a href="{{ route('complaints.index') }}" class="btn btn--ghost">Cancel</a>
                <button type="submit" class="btn btn--primary"><x-icon name="send" :size="18" /> Submit complaint</button>
            </div>
        </form>

        <aside class="card">
            <div class="card__head"><h3>What happens next</h3></div>
            <ol class="next-list">
                <li><b>Submitted</b><span>Your complaint reaches the barangay.</span></li>
                <li><b>Under Review</b><span>An admin checks the details.</span></li>
                <li><b>Approved</b><span>The complaint is confirmed and responders are chosen.</span></li>
                <li><b>Action in Progress</b><span>The responders work on the problem.</span></li>
                <li><b>Resolved</b><span>You can rate the service.</span></li>
            </ol>
        </aside>
    </div>
@endsection
