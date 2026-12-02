export default function Welcome() {
    return (
        <main className="flex min-h-screen items-center justify-center bg-slate-950 px-6 text-white">
            <div className="max-w-2xl text-center">
                <p className="mb-4 text-sm font-semibold uppercase tracking-[0.35em] text-indigo-400">
                    Nursing College Management System
                </p>
                <h1 className="text-6xl font-bold tracking-tight">
                    NEXUS
                </h1>
                <p className="mt-6 text-lg text-slate-400">
                    One platform. Every college. Connected management.
                </p>
                <div className="mt-10 flex flex-wrap items-center justify-center gap-4">
                    <a
                        href="/platform/login"
                        className="inline-flex rounded-lg bg-indigo-600 px-6 py-3 font-medium text-white transition hover:bg-indigo-500"
                    >
                        Platform SuperAdmin Portal →
                    </a>
                </div>
            </div>
        </main>
    );
}
