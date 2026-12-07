@php($cu = auth()->user())
@if(! ($cu && $cu->isStaffOrAdmin()))
<div x-data="chatWidget(@js($cu ? ['name'=>$cu->name,'email'=>$cu->email] : null))" x-init="init()" class="fixed bottom-5 right-5 z-50">
    <button @click="toggle()" class="relative h-14 w-14 rounded-full bg-gradient-to-br from-brand-600 to-violet-600 text-white shadow-xl shadow-brand-500/40 grid place-items-center hover:scale-105 transition" aria-label="Live chat">
        <svg x-show="!open" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M21 12a8 8 0 01-11.6 7.1L4 20l1-4.3A8 8 0 1121 12z"/></svg>
        <svg x-show="open" x-cloak class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6L6 18"/></svg>
        <span x-show="unread>0 && !open" x-cloak x-text="unread" class="absolute -top-1 -right-1 h-5 min-w-5 px-1 rounded-full bg-rose-500 text-[11px] font-bold grid place-items-center"></span>
    </button>

    <div x-show="open" x-cloak x-transition class="absolute bottom-[4.5rem] right-0 w-[22rem] max-w-[calc(100vw-2.5rem)] card shadow-2xl overflow-hidden flex flex-col" style="height:30rem;max-height:calc(100vh - 7rem)">
        <div class="bg-gradient-to-r from-brand-600 to-violet-600 text-white px-4 py-3">
            <p class="font-semibold">Live Support</p>
            <p class="text-xs text-white/80 flex items-center gap-1.5"><span class="h-2 w-2 rounded-full" :class="online ? 'bg-emerald-300' : 'bg-slate-300'"></span><span x-text="online ? 'We are online' : 'Offline — leave a message'"></span></p>
        </div>

        {{-- guests: Start chat -> name -> email -> chat. Logged-in clients go straight to the chat. --}}
        <div x-show="!ready" class="flex-1 flex flex-col min-h-0">
            <div class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50">
                <div class="flex justify-start"><div class="max-w-[85%] rounded-2xl rounded-bl-sm border border-slate-200 bg-white px-3.5 py-2 text-sm">Hi 👋 Welcome to {{ config('app.name') }} support. Click the button below to start a chat with our team.</div></div>
                <template x-if="step!=='welcome'"><div class="space-y-3">
                    <div class="flex justify-start"><div class="max-w-[85%] rounded-2xl rounded-bl-sm border border-slate-200 bg-white px-3.5 py-2 text-sm">Please send your <b>name</b> to get started.</div></div>
                    <template x-if="step==='email'"><div class="space-y-3">
                        <div class="flex justify-end"><div class="max-w-[80%] rounded-2xl rounded-br-sm bg-brand-600 px-3.5 py-2 text-sm text-white" x-text="form.name"></div></div>
                        <div class="flex justify-start"><div class="max-w-[85%] rounded-2xl rounded-bl-sm border border-slate-200 bg-white px-3.5 py-2 text-sm">Nice to meet you! Now please send your <b>email address</b>.</div></div>
                    </div></template>
                </div></template>
            </div>
            <div class="border-t border-slate-200 bg-white p-3">
                <p x-show="error" x-text="error" class="mb-2 text-xs text-rose-600"></p>
                <button x-show="step==='welcome'" @click="step='name'; error=''" type="button" class="btn-primary w-full justify-center">Start chat</button>
                <form x-show="step==='name'" @submit.prevent="nextName()" class="flex items-center gap-2">
                    <input x-model="form.name" maxlength="120" placeholder="Your name" autocomplete="name" class="input !py-2" x-ref="nameInput">
                    <button class="btn-primary !px-3 !py-2">Send</button>
                </form>
                <form x-show="step==='email'" @submit.prevent="nextEmail()" class="flex items-center gap-2">
                    <input x-model="form.email" type="email" maxlength="190" placeholder="you@example.com" autocomplete="email" class="input !py-2">
                    <button class="btn-primary !px-3 !py-2">Send</button>
                </form>
            </div>
        </div>

        <div x-show="ready" x-cloak class="flex-1 flex flex-col min-h-0">
            <div x-ref="list" class="flex-1 overflow-y-auto p-4 space-y-3 bg-slate-50">
                <div x-show="!started" class="flex justify-start"><div class="max-w-[85%] rounded-2xl rounded-bl-sm border border-slate-200 bg-white px-3.5 py-2 text-sm" x-text="'Hi ' + (form.name||'there').split(' ')[0] + '! How can we help you today? Type your message below.'"></div></div>
                <template x-for="m in messages" :key="m.id">
                    <div :class="m.from==='visitor' ? 'flex justify-end' : 'flex justify-start'">
                        <div class="max-w-[80%] rounded-2xl px-3.5 py-2 text-sm" :class="m.from==='visitor' ? 'bg-brand-600 text-white rounded-br-sm' : 'bg-white border border-slate-200 rounded-bl-sm'">
                            <p x-show="m.body" x-text="m.body" class="whitespace-pre-wrap break-words"></p>
                            <a x-show="m.file" :href="m.file" class="underline text-xs block mt-1" x-text="'📎 ' + (m.file_name||'attachment')"></a>
                            <p class="text-[10px] mt-1 opacity-60" x-text="m.at"></p>
                        </div>
                    </div>
                </template>
                <p x-show="closed" class="text-center text-xs text-slate-500">This conversation was closed by support.</p>
            </div>
            <form x-show="!closed" @submit.prevent="send()" class="border-t border-slate-200 p-3 flex items-center gap-2 bg-white">
                <label class="cursor-pointer p-2 rounded-lg hover:bg-slate-100" title="Attach file">📎<input type="file" x-ref="file" class="hidden" @change="fileName=$event.target.files[0]?.name||''"></label>
                <input x-model="text" maxlength="3000" placeholder="Type a message…" class="input !py-2">
                <button class="btn-primary !px-3 !py-2" :disabled="busy">Send</button>
            </form>
            <p x-show="error" x-text="error" class="text-xs px-3 pb-2 text-rose-600"></p>
            <p x-show="fileName && !closed" x-text="'Attached: '+fileName" class="text-xs px-3 pb-2 text-slate-500"></p>
        </div>
    </div>
</div>

<script>
function chatWidget(user) {
    return {
        open:false, started:false, step:user?'chat':'welcome', closed:false, online:false, busy:false, error:'', unread:0,
        messages:[], lastId:0, text:'', fileName:'', timer:null,
        form:{name:user?user.name:'', email:user?user.email:'', message:''},
        token:null,
        get ready(){ return this.started || this.step==='chat' },
        nextName(){ this.error=''; if(!this.form.name.trim()){ this.error='Please enter your name.'; return } this.step='email' },
        nextEmail(){ this.error=''; if(!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(this.form.email.trim())){ this.error='Please enter a valid email address.'; return } this.step='chat' },
        csrf(){ return document.querySelector('meta[name=csrf-token]').content },
        hdr(){ return this.token ? {'X-Chat-Token':this.token,'Accept':'application/json'} : {'Accept':'application/json'} },
        init(){
            try { this.token = localStorage.getItem('chat_token') } catch(e){}
            this.poll();
            this.timer = setInterval(()=>this.poll(), 4000);
        },
        toggle(){ this.open=!this.open; if(this.open){ this.unread=0; this.scroll(); } },
        scroll(){ this.$nextTick(()=>{ if(this.$refs.list) this.$refs.list.scrollTop=this.$refs.list.scrollHeight }) },
        async poll(){
            try{
                const r = await fetch('{{ route('chat.messages') }}?after='+this.lastId, {headers:this.hdr(), credentials:'same-origin'});
                if(!r.ok) return;
                const d = await r.json();
                this.online = d.online; this.started = d.started; this.closed = !!d.closed;
                if(d.messages && d.messages.length){
                    d.messages.forEach(m=>{ if(!this.messages.find(x=>x.id===m.id)){ this.messages.push(m); if(m.from==='admin' && !this.open) this.unread++; } this.lastId=Math.max(this.lastId,m.id) });
                    this.scroll();
                }
            }catch(e){}
        },
        async start(msg){
            this.busy=true; this.error=''; this.form.message=msg;
            try{
                const r = await fetch('{{ route('chat.start') }}', {method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':this.csrf(),'Accept':'application/json', ...(this.token?{'X-Chat-Token':this.token}:{})}, body:JSON.stringify(this.form), credentials:'same-origin'});
                const d = await r.json();
                if(!r.ok){ this.error = d.message || 'Please check your details.'; return }
                this.token = d.token; try{ localStorage.setItem('chat_token', d.token) }catch(e){}
                this.started = true; this.online = d.online; this.form.message=''; this.text=''; await this.poll();
            }catch(e){ this.error='Could not connect. Please try again.' } finally { this.busy=false }
        },
        async send(){
            if(!this.started){
                if(!this.text.trim()){ this.error='Please type a message first.'; return }
                await this.start(this.text); return;
            }
            if(!this.text.trim() && !this.$refs.file.files.length) return;
            this.busy=true;
            const fd = new FormData(); fd.append('message', this.text);
            if(this.$refs.file.files.length) fd.append('file', this.$refs.file.files[0]);
            try{
                await fetch('{{ route('chat.send') }}', {method:'POST', headers:{'X-CSRF-TOKEN':this.csrf(),'Accept':'application/json', ...(this.token?{'X-Chat-Token':this.token}:{})}, body:fd, credentials:'same-origin'});
                this.text=''; this.$refs.file.value=''; this.fileName=''; await this.poll();
            } finally { this.busy=false }
        }
    }
}
</script>
@endif
