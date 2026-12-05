"use client";

import { useEffect, useState } from "react";

const questions = [
  "What Are The Latest CMS Marketing Requirements?",
  "Where Can I Find Information About Leadstar?",
  "What Resources Do We Have Available For Medicare Supplement?",
];

const ROW_HEIGHT = 75;
const INTERVAL = 4000;
const DURATION = 700;

export function KnowledgeAssistantQuestions() {
  const [index, setIndex] = useState(0);
  const [animate, setAnimate] = useState(true);

  // Three copies allow seamless looping.
  const items = [...questions, ...questions, ...questions];

  useEffect(() => {
    const timer = window.setInterval(() => {
      setAnimate(true);
      setIndex((current) => current + 1);
    }, INTERVAL);

    return () => window.clearInterval(timer);
  }, []);

  const handleTransitionEnd = () => {
    if (index >= questions.length) {
      setAnimate(false);
      setIndex((current) => current - questions.length);
    }
  };

  return (
    <section className="bg-white py-20 md:py-24 lg:py-28">
      <div className="mx-auto w-full max-w-[1600px] px-6 md:px-10 lg:px-12">

        <div className="grid items-center gap-10 md:grid-cols-[300px_1fr] lg:gap-16">

          {/* Heading */}
          <h2 className="text-center text-3xl font-semibold text-[#103e52] md:text-left md:text-4xl lg:text-5xl">
            Try asking...
          </h2>

          {/* Carousel */}
          <div
            className="relative overflow-hidden"
            style={{ height: ROW_HEIGHT * 3 }}
          >
            {/* Moving questions */}
            <div
              className="flex flex-col"
              style={{
                transform: `translateY(-${index * ROW_HEIGHT}px)`,
                transition: animate
                  ? `transform ${DURATION}ms ease-in-out`
                  : "none",
              }}
              onTransitionEnd={handleTransitionEnd}
            >
              {items.map((question, i) => (
                <div
                  key={`${question}-${i}`}
                  className="flex items-center"
                  style={{
                    height: ROW_HEIGHT,
                    minHeight: ROW_HEIGHT,
                  }}
                >
                  <p className="m-0 text-lg font-semibold italic text-[#aaaaaa] lg:text-[32px]">
                    &ldquo;{question}&rdquo;
                  </p>
                </div>
              ))}
            </div>

            {/* Fixed center highlight */}
            <div
              className="pointer-events-none absolute inset-x-0 overflow-hidden"
              style={{
                top: ROW_HEIGHT,
                height: ROW_HEIGHT,
              }}
            >
              <div
                className="flex flex-col"
                style={{
                  transform: `translateY(-${(index + 1) * ROW_HEIGHT}px)`,
                  transition: animate
                    ? `transform ${DURATION}ms ease-in-out`
                    : "none",
                }}
              >
                {items.map((question, i) => (
                  <div
                    key={`active-${i}`}
                    className="flex items-center"
                    style={{
                      height: ROW_HEIGHT,
                      minHeight: ROW_HEIGHT,
                    }}
                  >
                    <p className="m-0 text-lg font-semibold italic text-[#333333] lg:text-[32px]">
                      &ldquo;{question}&rdquo;
                    </p>
                  </div>
                ))}
              </div>
            </div>

          </div>

        </div>
      </div>
    </section>
  );
}