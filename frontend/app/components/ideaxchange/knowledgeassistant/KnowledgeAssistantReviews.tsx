"use client";

import { useState } from "react";
import Image from "next/image";

type Review = {
  quote: string;
  name: string;
  title: string;
};

const reviews: Review[] = [
  {
    quote:
      "Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.",
    name: "Jane Doe",
    title: "Company and/or Title",
  },
  {
    quote:
      "Knowledge Assistant makes it easier to find the information we need without spending time searching through multiple resources. Having everything in one place helps streamline our daily workflow.",
    name: "John Smith",
    title: "Company and/or Title",
  },
  {
    quote:
      "Being able to ask questions and quickly find relevant information has been incredibly useful. Knowledge Assistant provides a convenient way to access trusted resources when we need them.",
    name: "Alex Johnson",
    title: "Company and/or Title",
  },
];

export function KnowledgeAssistantReviews() {
  const [activeIndex, setActiveIndex] = useState(0);

  const previousReview = () => {
    setActiveIndex(
      (current) => (current - 1 + reviews.length) % reviews.length
    );
  };

  const nextReview = () => {
    setActiveIndex((current) => (current + 1) % reviews.length);
  };

  const activeReview = reviews[activeIndex];

  return (
    <section className="relative overflow-hidden bg-white pt-20 pb-40 md:pb-60 lg:pb-80 lg:pt-40">

      <div className="mx-auto w-full max-w-[1920px] px-6 md:px-10 lg:px-12">

        <div className="flex items-center justify-center gap-6 md:gap-10">

          {/* Previous Button */}
          <button
            type="button"
            onClick={previousReview}
            aria-label="Previous review"
            className="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-full bg-[#dedede] text-white transition hover:bg-[#103e52] md:h-12 md:w-12"
          >
            <svg
              width="22"
              height="22"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="1.5"
              strokeLinecap="round"
              strokeLinejoin="round"
              aria-hidden="true"
            >
              <path d="M19 12H5" />
              <path d="m12 19-7-7 7-7" />
            </svg>
          </button>

          {/* Review Card */}
          <div className="w-full max-w-[1400px] rounded-2xl bg-white px-6 py-10 text-center shadow-[0_4px_25px_rgba(0,0,0,0.10)] md:px-14 md:py-12">

            {/* Quote Icon */}
            <div className="mb-6 flex justify-center">
              <Image
                src="https://headlessameril.wpenginepowered.com/wp-content/uploads/2026/11/quotation-mark-logo.png"
                alt=""
                width={140}
                height={85}
                className="h-auto w-[130px] object-contain pb-4"
              />
            </div>

            {/* Review */}
            <blockquote className="mx-auto text-lg font-semibold leading-snug text-[#333333] md:text-xl lg:text-[32px]">
              &ldquo;{activeReview.quote}&rdquo;
            </blockquote>

            {/* Reviewer */}
            <div className="mt-6">
              <p className="text-lg font-bold uppercase text-[#103e52] md:text-2xl">
                {activeReview.name}
              </p>

              <p className="mt-1 text-base text-[#103e52] md:text-lg">
                {activeReview.title}
              </p>
            </div>

          </div>

          {/* Next Button */}
          <button
            type="button"
            onClick={nextReview}
            aria-label="Next review"
            className="flex h-10 w-10 shrink-0 cursor-pointer items-center justify-center rounded-full bg-[#dedede] text-white transition hover:bg-[#103e52] md:h-12 md:w-12"
          >
            <svg
              width="22"
              height="22"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              strokeWidth="1.5"
              strokeLinecap="round"
              strokeLinejoin="round"
              aria-hidden="true"
            >
              <path d="M5 12h14" />
              <path d="m12 5 7 7-7 7" />
            </svg>
          </button>

        </div>

      </div>
    </section>
  );
}