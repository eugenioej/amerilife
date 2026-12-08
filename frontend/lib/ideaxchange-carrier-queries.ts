/** Carrier Spotlight — carrier profiles and resources. */

export type IdeaxchangeCarrierResource = {
  label?: string | null;
  icon?: string | null;
  type?: "file" | "link" | "email" | null;
  url?: string | null;
  fileUrl?: string | null;
  mimeType?: string | null;
};

export type IdeaxchangeCarrierHighlight = {
  icon?: string | null;
  label?: string | null;
};

export type CarrierImage = {
  sourceUrl?: string | null;
  altText?: string | null;
};

export type CarrierRating = {
  agency?: string | null;
  rating?: string | null;
  description?: string | null;
  outlook?: string | null;
  logo?: CarrierImage | null;
};

export type CarrierProductCard = {
  title?: string | null;
  url?: string | null;
};

export type CarrierProductSection = {
  title?: string | null;
  cards?: CarrierProductCard[] | null;
};

export type CarrierCoreProducts = {
  states?: string | null;
  sections?: CarrierProductSection[] | null;
};

export type CarrierContactRow = {
  area?: string | null;
  description?: string | null;
  phone?: string | null;
  email?: string | null;
};

export type CarrierContactSection = {
  title?: string | null;
  rows?: CarrierContactRow[] | null;
};

export type CarrierContactInformation = {
  homeOfficeAddress?: string | null;
  sections?: CarrierContactSection[] | null;
};

export type CarrierListItem = {
  id: string;
  slug?: string | null;
  title?: string | null;
  excerpt?: string | null;
  featuredImage?: {
    node?: { sourceUrl?: string | null; altText?: string | null };
  } | null;
  ideaxchangeCarrierFields?: {
    isSpotlight?: boolean | null;
    isFeatured?: boolean | null;
    isHero?: boolean | null;
    brandColor?: string | null;
    websiteUrl?: string | null;
    visibility?: string | null;
    highlights?: IdeaxchangeCarrierHighlight[] | null;
    carrierResources?: IdeaxchangeCarrierResource[] | null;
  } | null;
};

export type CarrierDetail = CarrierListItem & {
  content?: string | null;

  ideaxchangeCarrierFields?: CarrierListItem["ideaxchangeCarrierFields"] & {
    planOptionsInfoUrl?: string | null;
    applicationMethodsUrl?: string | null;
    coloredLogo?: CarrierImage | null;
    carrierRatings?: CarrierRating[] | null;
    coreProducts?: CarrierCoreProducts | null;
    contactInformation?: CarrierContactInformation | null;
  };

  seo?: {
    title?: string | null;
    metaDesc?: string | null;
    canonical?: string | null;
    opengraphTitle?: string | null;
    opengraphDescription?: string | null;
  } | null;
};

export type CarriersConnectionResult = {
  ideaxchangeCarriers?: {
    nodes: CarrierListItem[];
    pageInfo?: {
      hasNextPage?: boolean;
      endCursor?: string | null;
    };
  };
};

export type CarrierBySlugResult = {
  ideaxchangeCarrier?: CarrierDetail | null;
};

const CARRIER_LIST_FIELDS = `
  id
  slug
  title
  excerpt
  featuredImage {
    node {
      sourceUrl
      altText
    }
  }
  ideaxchangeCarrierFields {
    isSpotlight
    isFeatured
    isHero
    brandColor
    websiteUrl
    visibility
  }
`;

export const GET_CARRIERS = `
  query GetCarriers($first: Int!, $after: String) {
    ideaxchangeCarriers(
      first: $first
      after: $after
      where: { orderby: { field: MENU_ORDER, order: ASC }, status: PUBLISH }
    ) {
      nodes {
        ${CARRIER_LIST_FIELDS}
      }
      pageInfo {
        hasNextPage
        endCursor
      }
    }
  }
`;

export const GET_CARRIER_BY_SLUG = `
  query GetCarrierBySlug($slug: ID!) {
    ideaxchangeCarrier(id: $slug, idType: SLUG) {
      id
      slug
      title
      excerpt
      content

      featuredImage {
        node {
          sourceUrl
          altText
        }
      }

      ideaxchangeCarrierFields {
        isSpotlight
        isFeatured
        isHero
        brandColor
        websiteUrl
        visibility
        planOptionsInfoUrl
        applicationMethodsUrl

        coloredLogo {
          sourceUrl
          altText
        }

        highlights {
          icon
          label
        }

        carrierResources {
          label
          icon
          type
          url
          fileUrl
          mimeType
        }

        carrierRatings {
          agency
          rating
          description
          outlook
          logo {
            sourceUrl
            altText
          }
        }

        coreProducts {
          states
          sections {
            title
            cards {
              title
              url
            }
          }
        }

        contactInformation {
          homeOfficeAddress
          sections {
            title
            rows {
              area
              description
              phone
              email
            }
          }
        }
      }

      seo {
        title
        metaDesc
        canonical
        opengraphTitle
        opengraphDescription
      }
    }
  }
`;

/** Paginated carriers for server-side search. */
export type CarrierSearchNode = {
  id: string;
  slug?: string | null;
  title?: string | null;
  excerpt?: string | null;
  content?: string | null;
  ideaxchangeCarrierFields?: {
    visibility?: string | null;
    highlights?: Array<{ label?: string | null } | null> | null;
  } | null;
};

export type CarriersSearchBatchResult = {
  ideaxchangeCarriers?: {
    pageInfo: {
      hasNextPage: boolean;
      endCursor: string | null;
    };
    nodes: CarrierSearchNode[];
  };
};

export const GET_CARRIERS_SEARCH_BATCH = `
  query GetCarriersSearchBatch($first: Int!, $after: String) {
    ideaxchangeCarriers(
      first: $first
      after: $after
      where: { orderby: { field: TITLE, order: ASC }, status: PUBLISH }
    ) {
      pageInfo {
        hasNextPage
        endCursor
      }
      nodes {
        id
        slug
        title
        excerpt
        content
        ideaxchangeCarrierFields {
          visibility
          highlights {
            label
          }
        }
      }
    }
  }
`;
