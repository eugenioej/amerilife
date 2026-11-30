type StatRow = {
  affiliate: string;
  note?: string;
  eligible: number;
  active: number;
  questions: number;
  tried: number;
  participation: number;
  helpful: number;
  ratings: number;
  growth: string;
  topic: string;
};

const rows: StatRow[] = [
  {
    affiliate: "Northstar Benefits",
    note: "Highest participation",
    eligible: 300,
    active: 220,
    questions: 1540,
    tried: 240,
    participation: 80.0,
    helpful: 90.9,
    ratings: 308,
    growth: "+10.0%",
    topic: "Medicare Supplement",
  },
  {
    affiliate: "Summit Advisors",
    eligible: 240,
    active: 170,
    questions: 1105,
    tried: 190,
    participation: 79.2,
    helpful: 90.0,
    ratings: 220,
    growth: "+6.3%",
    topic: "CMS Marketing",
  },
  {
    affiliate: "Evergreen Partners",
    eligible: 220,
    active: 140,
    questions: 770,
    tried: 160,
    participation: 72.7,
    helpful: 90.0,
    ratings: 150,
    growth: "+7.7%",
    topic: "LeadStar",
  },
  {
    affiliate: "Harbor Health",
    note: "Most improved",
    eligible: 180,
    active: 110,
    questions: 605,
    tried: 130,
    participation: 72.2,
    helpful: 90.9,
    ratings: 121,
    growth: "+37.5%",
    topic: "CMS Marketing",
  },
  {
    affiliate: "Prairie Insurance",
    eligible: 160,
    active: 100,
    questions: 480,
    tried: 110,
    participation: 68.8,
    helpful: 87.5,
    ratings: 96,
    growth: "+5.3%",
    topic: "Medicare Supplement",
  },
  {
    affiliate: "Crest Financial",
    eligible: 100,
    active: 60,
    questions: 300,
    tried: 70,
    participation: 70.0,
    helpful: 81.5,
    ratings: 65,
    growth: "+9.1%",
    topic: "Agent Onboarding",
  },
];

const totals: StatRow = {
  affiliate: "All Affiliates",
  eligible: 1200,
  active: 800,
  questions: 4800,
  tried: 900,
  participation: 75.0,
  helpful: 89.6,
  ratings: 960,
  growth: "+11.1%",
  topic: "Medicare Supplement",
};

const numberFormat = new Intl.NumberFormat("en-US");

function ParticipationCell({
  value,
  tried,
}: {
  value: number;
  tried: number;
}) {
  return (
    <div className="min-w-[85px]">
      <div className="font-semibold text-[#103e52]">
        {value.toFixed(1)}%
      </div>

      <div className="mt-1 h-[2px] w-12 bg-gray-200">
        <div
          className="h-full bg-[#103e52]"
          style={{ width: `${Math.min(value, 100)}%` }}
        />
      </div>

      <div className="mt-1 text-[12px] text-gray-500">
        {tried} tried
      </div>
    </div>
  );
}

function StatsTableRow({
  row,
  isTotal = false,
}: {
  row: StatRow;
  isTotal?: boolean;
}) {
  return (
    <tr
      className={`border-b border-gray-200 ${
        isTotal ? "bg-[#f4f4f4] font-semibold" : "bg-white"
      }`}
    >
      <td className="px-4 py-4">
        <div className="font-semibold text-[#103e52]">
          {row.affiliate}
        </div>

        {row.note && (
          <div className="mt-1 text-[12px] text-[#103e52]">
            {row.note}
          </div>
        )}
      </td>

      <td className="px-4 py-4">{numberFormat.format(row.eligible)}</td>

      <td className="px-4 py-4 font-semibold">
        {numberFormat.format(row.active)}
      </td>

      <td className="px-4 py-4 font-semibold">
        {numberFormat.format(row.questions)}
      </td>

      <td className="px-4 py-4">
        <ParticipationCell
          value={row.participation}
          tried={row.tried}
        />
      </td>

      <td className="px-4 py-4">
        <div className="font-semibold">
          {row.helpful.toFixed(1)}%
        </div>

        <div className="mt-1 text-[12px] text-gray-500">
          {row.ratings} ratings
        </div>
      </td>

      <td className="px-4 py-4 font-semibold">{row.growth}</td>

      <td className="px-4 py-4">
        {isTotal ? (
          <span>{row.topic}</span>
        ) : (
          <span className="inline-block whitespace-nowrap bg-[#d9fbfc] px-2 py-1 text-base font-semibold italic text-[#103e52]">
            {row.topic}
          </span>
        )}
      </td>
    </tr>
  );
}

export function KnowledgeAssistantStats() {
  return (
    <section className="bg-white py-24 md:py-32 lg:py-40">
      <div className="mx-auto w-full max-w-[1920px] px-6 md:px-10 lg:px-12">

        <h2 className="mb-14 text-center text-3xl font-semibold text-[#103e52] md:text-4xl lg:text-5xl">
          Knowledge Assistant by the Numbers
        </h2>

        <div className="mx-auto max-w-[1600px] overflow-hidden border border-gray-200 bg-white rounded-2xl">

          <div className="overflow-x-auto">
            <table className="w-full border-collapse text-left text-base text-[#103e52]">

              <thead>
                <tr className="border-b border-gray-200 bg-[#f7f7f7] text-[16px] font-semibold text-[#333333]">
                  <th className="px-4 py-4">Affiliate</th>
                  <th className="px-4 py-4">Eligible users</th>
                  <th className="px-4 py-4">Active users</th>
                  <th className="px-4 py-4">Questions ↓</th>
                  <th className="px-4 py-4">Tried / eligible</th>
                  <th className="px-4 py-4">Rated helpful</th>
                  <th className="px-4 py-4">Users MoM</th>
                  <th className="px-4 py-4">Most-searched topic</th>
                </tr>
              </thead>

              <tbody>
                {rows.map((row) => (
                  <StatsTableRow key={row.affiliate} row={row} />
                ))}

                <StatsTableRow row={totals} isTotal />
              </tbody>

            </table>
          </div>

        </div>
      </div>
    </section>
  );
}