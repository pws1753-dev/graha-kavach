import Link from "next/link";

export default function NotFound() {
  return (
    <main id="main" className="mx-auto max-w-3xl px-5 py-20">
      <h1 className="text-3xl font-semibold">Page not found</h1>
      <p className="mt-4 text-foreground-muted">This page may have moved or been removed.</p>
      <div className="mt-6 flex flex-wrap gap-5 text-primary underline underline-offset-4">
        <Link href="/">Go to the homepage</Link>
        <Link href="/blog">Browse fire safety guides</Link>
      </div>
    </main>
  );
}
