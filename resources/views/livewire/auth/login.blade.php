<div>
    <div class="bg-surface/80 backdrop-blur-sm rounded-2xl border border-border shadow-2xl p-8">
        <h2 class="text-xl font-semibold text-text-strong mb-1">Masuk ke Akun Anda</h2>
        <p class="text-sm text-muted mb-6">Gunakan email dan password yang telah diberikan</p>

        <form wire:submit="authenticate" class="space-y-5">
            {{-- Email --}}
            <div>
                <label for="email" class="block text-sm font-medium text-text mb-1.5">Email</label>
                <input wire:model="email" type="email" id="email" autocomplete="email" autofocus
                    class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text placeholder-muted text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent transition-shadow"
                    placeholder="nama@dinas.go.id">
                @error('email')
                    <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            {{-- Password --}}
            <div>
                <label for="password" class="block text-sm font-medium text-text mb-1.5">Password</label>
                <input wire:model="password" type="password" id="password" autocomplete="current-password"
                    class="w-full rounded-lg border border-border bg-field px-4 py-2.5 text-text placeholder-muted text-sm focus:outline-none focus:ring-2 focus:ring-accent focus:border-transparent transition-shadow"
                    placeholder="••••••••">
                @error('password')
                    <p class="mt-1.5 text-sm text-danger">{{ $message }}</p>
                @enderror
            </div>

            {{-- Remember --}}
            <div class="flex items-center">
                <input wire:model="remember" type="checkbox" id="remember"
                    class="w-4 h-4 rounded border-border bg-field text-accent focus:ring-accent focus:ring-offset-0">
                <label for="remember" class="ml-2 text-sm text-muted">Ingat saya</label>
            </div>

            {{-- Self-Hosted ALTCHA Checkbox ("Saya bukan robot") --}}
            <div
                x-data="{
                    state: $wire.captchaPayload ? 'verified' : 'unverified',
                    reset() {
                        this.state = 'unverified';
                    },
                    sha256Hex(ascii) {
                        const rightRotate = (value, amount) => (value >>> amount) | (value << (32 - amount));
                        const mathPow = Math.pow;
                        const maxWord = mathPow(2, 32);
                        let result = '';
                        const words = [];
                        const asciiBitLength = ascii.length * 8;
                        let hash = [
                            0x6a09e667, 0xbb67ae85, 0x3c6ef372, 0xa54ff53a,
                            0x510e527f, 0x9b05688c, 0x1f83d9ab, 0x5be0cd19
                        ];
                        const k = [
                            0x428a2f98, 0x71374491, 0xb5c0fbcf, 0xe9b5dba5, 0x3956c25b, 0x59f111f1, 0x923f82a4, 0xab1c5ed5,
                            0xd807aa98, 0x12835b01, 0x243185be, 0x550c7dc3, 0x72be5d74, 0x80deb1fe, 0x9bdc06a7, 0xc19bf174,
                            0xe49b69c1, 0xefbe4786, 0x0fc19dc6, 0x240ca1cc, 0x2de92c6f, 0x4a7484aa, 0x5cb0a9dc, 0x76f988da,
                            0x983e5152, 0xa831c66d, 0xb00327c8, 0xbf597fc7, 0xc6e00bf3, 0xd5a79147, 0x06ca6351, 0x14292967,
                            0x27b70a85, 0x2e1b2138, 0x4d2c6dfc, 0x53380d13, 0x650a7354, 0x766a0abb, 0x81c2c92e, 0x92722c85,
                            0xa2bfe8a1, 0xa81a664b, 0xc24b8b70, 0xc76c51a3, 0xd192e819, 0xd6990624, 0xf40e3585, 0x106aa070,
                            0x19a4c116, 0x1e376c08, 0x2748774c, 0x34b0bcb5, 0x391c0cb3, 0x4ed8aa4a, 0x5b9cca4f, 0x682e6ff3,
                            0x748f82ee, 0x78a5636f, 0x84c87814, 0x8cc70208, 0x90befffa, 0xa4506ceb, 0xbef9a3f7, 0xc67178f2
                        ];
                        ascii += '\x80';
                        while ((ascii.length % 64) - 56) ascii += '\x00';
                        for (let i = 0; i < ascii.length; i++) {
                            const j = ascii.charCodeAt(i);
                            words[i >> 2] |= j << ((3 - (i % 4)) * 8);
                        }
                        words[words.length] = (asciiBitLength / maxWord) | 0;
                        words[words.length] = asciiBitLength;
                        for (let j = 0; j < words.length;) {
                            const w = words.slice(j, (j += 16));
                            const oldHash = hash.slice(0);
                            for (let i = 0; i < 64; i++) {
                                const w15 = w[i - 15], w2 = w[i - 2];
                                const a = hash[0], e = hash[4];
                                const temp1 = hash[7]
                                    + (rightRotate(e, 6) ^ rightRotate(e, 11) ^ rightRotate(e, 25))
                                    + ((e & hash[5]) ^ (~e & hash[6]))
                                    + k[i]
                                    + (w[i] = i < 16 ? w[i] : (
                                        w[i - 16]
                                        + (rightRotate(w15, 7) ^ rightRotate(w15, 18) ^ (w15 >>> 3))
                                        + w[i - 7]
                                        + (rightRotate(w2, 17) ^ rightRotate(w2, 19) ^ (w2 >>> 10))
                                    ) | 0);
                                const temp2 = (rightRotate(a, 2) ^ rightRotate(a, 13) ^ rightRotate(a, 22))
                                    + ((a & hash[1]) ^ (a & hash[2]) ^ (hash[1] & hash[2]));
                                hash = [(temp1 + temp2) | 0].concat(hash);
                                hash[4] = (hash[4] + temp1) | 0;
                                hash.pop();
                            }
                            for (let i = 0; i < 8; i++) {
                                hash[i] = (hash[i] + oldHash[i]) | 0;
                            }
                        }
                        for (let i = 0; i < 8; i++) {
                            for (let j = 3; j + 1; j--) {
                                const b = (hash[i] >> (j * 8)) & 255;
                                result += (b < 16 ? '0' : '') + b.toString(16);
                            }
                        }
                        return result;
                    },
                    async verify() {
                        if (this.state === 'verifying' || this.state === 'verified') {
                            return;
                        }
                        this.state = 'verifying';

                        await new Promise(resolve => setTimeout(resolve, 250));

                        const item = $wire.captchaChallenge || {};
                        const max = Number(item.maxnumber || 5000);
                        const salt = String(item.salt || '');
                        const target = String(item.challenge || '');
                        let found = -1;

                        for (let n = 0; n <= max; n++) {
                            if (this.sha256Hex(salt + n) === target) {
                                found = n;
                                break;
                            }
                        }

                        if (found >= 0) {
                            const payload = btoa(JSON.stringify({
                                algorithm: item.algorithm || 'SHA-256',
                                challenge: target,
                                number: found,
                                salt: salt,
                                signature: item.signature || ''
                            }));
                            await $wire.set('captchaPayload', payload);
                            this.state = 'verified';
                        } else {
                            this.state = 'error';
                        }
                    }
                }"
                @altcha-reset.window="reset()"
            >
                <div
                    role="checkbox"
                    tabindex="0"
                    :aria-checked="state === 'verified' ? 'true' : 'false'"
                    aria-label="Verifikasi keamanan: Saya bukan robot"
                    @click="state === 'error' ? ($wire.refreshCaptcha(), reset()) : verify()"
                    @keydown.space.prevent="state === 'error' ? ($wire.refreshCaptcha(), reset()) : verify()"
                    @keydown.enter.prevent="state === 'error' ? ($wire.refreshCaptcha(), reset()) : verify()"
                    :class="{
                        'border-success bg-success-bg/40 cursor-default': state === 'verified',
                        'border-accent bg-field cursor-wait': state === 'verifying',
                        'border-danger bg-danger-bg/20 hover:bg-surface-soft cursor-pointer': state === 'unverified' && {{ $errors->has('captchaPayload') ? 'true' : 'false' }},
                        'border-border bg-field hover:border-border-strong hover:bg-surface-soft cursor-pointer': state === 'unverified' && !{{ $errors->has('captchaPayload') ? 'true' : 'false' }},
                        'border-danger bg-danger-bg/20 cursor-pointer': state === 'error'
                    }"
                    class="w-full rounded-xl border-2 p-3.5 flex items-center justify-between gap-3 select-none transition-all focus:outline-none focus:ring-2 focus:ring-accent"
                >
                    <div class="flex items-center gap-3.5">
                        {{-- Kotak Centang Besar (Ramah Lansia) --}}
                        <div
                            :class="{
                                'border-border-strong bg-surface': state === 'unverified',
                                'border-accent bg-surface': state === 'verifying',
                                'border-success bg-success text-white': state === 'verified',
                                'border-danger bg-danger text-white': state === 'error'
                            }"
                            class="w-7 h-7 rounded-lg border-2 flex items-center justify-center shrink-0 transition-colors shadow-sm"
                        >
                            {{-- State: Verifying Spinner --}}
                            <svg x-show="state === 'verifying'" x-cloak class="animate-spin h-4 w-4 text-accent" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"/>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/>
                            </svg>

                            {{-- State: Verified Checkmark --}}
                            <svg x-show="state === 'verified'" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                            </svg>

                            {{-- State: Error Icon --}}
                            <svg x-show="state === 'error'" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </div>

                        {{-- Label Teks Jelas & Ramah Pengguna Senior --}}
                        <div class="text-left">
                            <p class="text-base font-semibold text-text-strong leading-tight">
                                <span x-show="state === 'unverified'">Saya bukan robot</span>
                                <span x-show="state === 'verifying'" x-cloak>Memverifikasi...</span>
                                <span x-show="state === 'verified'" x-cloak class="text-success">Terverifikasi</span>
                                <span x-show="state === 'error'" x-cloak class="text-danger">Gagal memverifikasi</span>
                            </p>
                            <p class="text-xs text-muted mt-0.5">
                                <span x-show="state === 'unverified'">Klik kotak ini sebelum menekan tombol Masuk</span>
                                <span x-show="state === 'verifying'" x-cloak>Mohon tunggu sebentar...</span>
                                <span x-show="state === 'verified'" x-cloak>Verifikasi keamanan berhasil</span>
                                <span x-show="state === 'error'" x-cloak>Silakan muat ulang verifikasi</span>
                            </p>
                        </div>
                    </div>

                    {{-- Badge Proteksi Keamanan Lokal --}}
                    <div class="flex flex-col items-end shrink-0 text-right">
                        <div class="flex items-center gap-1 text-muted">
                            <svg class="w-4 h-4 text-accent" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                            </svg>
                            <span class="text-[11px] font-semibold tracking-wide uppercase">ALTCHA</span>
                        </div>
                        <span class="text-[10px] text-muted/80">Proteksi Lokal</span>
                    </div>
                </div>

                @error('captchaPayload')
                    <div class="mt-2 flex items-start gap-2 rounded-lg bg-danger-bg/60 border border-danger/30 px-3 py-2 text-sm text-danger">
                        <svg class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        </svg>
                        <span>{{ $message }}</span>
                    </div>
                @enderror
            </div>

            {{-- Submit --}}
            <button type="submit"
                class="w-full rounded-lg bg-primary hover:bg-primary-dark px-4 py-2.5 text-sm font-semibold text-white shadow-lg focus:outline-none focus:ring-2 focus:ring-accent focus:ring-offset-2 focus:ring-offset-surface transition-all cursor-pointer"
                wire:target="authenticate"
                wire:loading.attr="disabled"
                wire:loading.class="opacity-75 cursor-wait">
                <span wire:loading.remove wire:target="authenticate">Masuk</span>
                <span wire:loading.flex wire:target="authenticate" class="items-center justify-center gap-2">
                    <svg class="animate-spin h-4 w-4" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"/></svg>
                    Memproses...
                </span>
            </button>
        </form>
    </div>
</div>
