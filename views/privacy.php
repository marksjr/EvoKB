<div class="w-full max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white dark:bg-zinc-900 rounded-3xl p-8 md:p-12 shadow-sm ring-1 ring-slate-200 dark:ring-zinc-800 space-y-8">
        <header class="border-b border-slate-100 dark:border-zinc-800 pb-6">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-black uppercase tracking-widest bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-300 mb-3">
                LGPD &amp; Privacidade
            </span>
            <h1 class="text-3xl md:text-4xl font-black text-zinc-900 dark:text-white tracking-tight">
                Política de Privacidade — <?php echo htmlspecialchars($siteName ?? 'Evo KB'); ?>
            </h1>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                Transparência no tratamento de dados pessoais, cookies e retenção de registros conforme a LGPD (Lei nº 13.709/2018).
            </p>
        </header>

        <section class="space-y-3 text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
            <h2 class="text-lg font-black text-zinc-900 dark:text-white">1. Dados coletados e finalidade</h2>
            <ul class="list-disc pl-6 space-y-1.5">
                <li><strong>Autenticação e contas:</strong> nome, e-mail e credenciais criptografadas (bcrypt/argon2) para acesso às áreas restritas.</li>
                <li><strong>Formulários públicos e internos:</strong> apenas os dados informados explicitamente pelo titular no formulário enviado.</li>
                <li><strong>Busca e segurança:</strong> métricas agregadas de buscas sem resposta (para melhoria da base) e registros de segurança/rate limit sem armazenamento de payloads sensíveis em claro.</li>
            </ul>
        </section>

        <section class="space-y-3 text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
            <h2 class="text-lg font-black text-zinc-900 dark:text-white">2. Cookies e consentimento</h2>
            <p>
                Utilizamos cookies estritamente necessários para manter sua sessão autenticada, proteção contra CSRF e preferência de tema/idioma.
                Preferências de cookies permanecem válidas por até <strong><?php echo (int) ($cookieConsentDays ?? 365); ?> dias</strong> e podem ser revisadas a qualquer momento.
            </p>
            <div>
                <button type="button" onclick="if (typeof reopenCookieConsent === 'function') { reopenCookieConsent(); }"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary-600 text-white text-xs font-black uppercase tracking-wider shadow-sm hover:opacity-95 transition-opacity">
                    <i data-lucide="cookie" class="w-4 h-4"></i>
                    Gerenciar preferências de cookies
                </button>
            </div>
        </section>

        <section class="space-y-3 text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
            <h2 class="text-lg font-black text-zinc-900 dark:text-white">3. Retenção e descarte</h2>
            <p>
                Registros operacionais, logs de busca e métricas de atendimento são mantidos por no máximo
                <strong><?php echo (int) ($logRetentionDays ?? 90); ?> dias</strong>, sendo expurgados automaticamente após esse período.
            </p>
        </section>

        <section class="space-y-3 text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
            <h2 class="text-lg font-black text-zinc-900 dark:text-white">4. Direitos do titular (LGPD)</h2>
            <p>
                Você pode solicitar confirmação de tratamento, acesso, correção, portabilidade ou eliminação de dados pessoais
                <?php if (!empty($supportEmail)): ?>
                    entrando em contato pelo e-mail
                    <a href="mailto:<?php echo htmlspecialchars($supportEmail); ?>" class="font-bold text-primary-600 underline">
                        <?php echo htmlspecialchars($supportEmail); ?>
                    </a>.
                <?php else: ?>
                    entrando em contato com o administrador desta base de conhecimento.
                <?php endif; ?>
            </p>
        </section>
    </div>
</div>
