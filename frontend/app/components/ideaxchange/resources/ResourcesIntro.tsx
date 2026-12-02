export function ResourcesIntro() {
  return (
    <section className="grid grid-cols-1 items-center gap-8 lg:grid-cols-2 lg:gap-12">

      {/* Left column */}
      <div className="space-y-5">
        <h2 className="max-w-[400px] lg:max-w-[500px] text-3xl font-bold leading-tight text-[#244364] md:text-4xl">
          Everything You Need to Learn, Connect and Grow
        </h2>

        <p className="prose prose-sm mt-6 max-w-full lg:max-w-xl text-[var(--color-muted)] [&_p]:mb-4">
          Welcome to the ideaXchange Resources hub, where tools,
          courses, and learning opportunities power your success at
          AmeriLife. Build momentum with{" "}
          <strong>
            sales training, recruiting tools, knowledge resources and
            branding services.
          </strong>
        </p>

        <p className="prose prose-sm mt-6 max-w-full lg:max-w-xl text-[var(--color-muted)] [&_p]:mb-4">
          Build skills, connect with colleagues and move your career
          forward. Explore the resources below to learn, collaborate
          and thrive.
        </p>
      </div>

      {/* Right column: Vimeo video */}
      <div className="relative aspect-video w-full overflow-hidden rounded-md bg-[#102735]">
        <iframe
          src="https://player.vimeo.com/video/1248093260"
          title="ideaXchange Resources Video"
          className="absolute inset-0 h-full w-full"
          allow="autoplay; fullscreen; picture-in-picture"
          allowFullScreen
        />
      </div>

    </section>
  );
}