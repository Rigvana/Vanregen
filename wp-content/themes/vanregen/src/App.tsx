import { Fragment, useEffect, useRef, useState, type FormEvent } from 'react';
import defaultLogo from '../assets/images/van-regen-logo.webp';
import {
  ArrowRight,
  ArrowUpRight,
  Battery,
  Check,
  CircuitBoard,
  ChevronDown,
  ChevronLeft,
  ChevronRight,
  ClipboardCheck,
  Cpu,
  Database,
  FileCheck2,
  Factory,
  Gem,
  HardDrive,
  IndianRupee,
  Leaf,
  Laptop,
  Mail,
  MapPin,
  Phone,
  Printer,
  PackageCheck,
  Recycle,
  Server,
  Search,
  ShieldCheck,
  Sprout,
  X,
  type LucideIcon,
} from 'lucide-react';

type RenderedText = { rendered: string };
type EmbeddedMedia = {
  source_url: string;
  alt_text: string;
  media_details?: {
    width?: number;
    height?: number;
    sizes?: Record<string, { source_url: string; width: number; height: number }>;
  };
};
type ImpactMetric = {
  label: string;
  value: string;
  description: string;
  icon?: string;
};
const DEFAULT_IMPACT_METRICS: ImpactMetric[] = [
  { label: 'Children Supported', value: '000+', description: '' },
  { label: 'Devices Refurbished', value: '000+', description: '' },
  { label: 'Schools Reached', value: '00+', description: '' },
  { label: 'Community Programs', value: '00+', description: '' },
];
type WordPressPage = {
  id: number;
  slug: string;
  title: RenderedText;
  content: RenderedText;
  excerpt: RenderedText;
  link: string;
  meta?: Record<string, string | string[]>;
};
type WordPressItem = {
  id: number;
  slug: string;
  title: RenderedText;
  content: RenderedText;
  excerpt: RenderedText;
  link: string;
  meta?: Record<string, string | string[]>;
  _embedded?: { 'wp:featuredmedia'?: EmbeddedMedia[] };
};
type ImpactMetricsResponse = {
  vanregen_impact_metrics?: unknown;
};
type NetworkLogoItem = {
  id: number;
  title: RenderedText;
  meta?: Record<string, unknown>;
  _embedded?: { 'wp:featuredmedia'?: EmbeddedMedia[] };
};
type ServiceDirectoryItem = {
  title: string;
  excerpt: string;
  icon: LucideIcon;
  image: string;
  slug: string;
  link: string;
  products?: string[];
};
type NavigationItem = {
  id: string | number;
  title: string;
  url: string;
  target?: string;
  children?: NavigationItem[];
};
type SiteConfig = {
  restUrl: string;
  restNonce: string;
  pageSlug: string;
  postType?: string;
  isHome?: boolean;
  siteUrl: string;
  logoUrl?: string;
  heroMedia?: Record<string, string>;
  pageUrls: Record<string, string>;
  navigation?: NavigationItem[];
  siteCopy?: Record<string, string>;
};
type InquiryProduct = {
  product: string;
  quantity: string;
};
type InquiryServiceSelection = {
  service: string;
  products: InquiryProduct[];
};
type Inquiry = {
  name: string;
  company: string;
  email: string;
  phone: string;
  services: InquiryServiceSelection[];
  message: string;
  consent: boolean;
  website: string;
};

function imageAttributes(media?: EmbeddedMedia) {
  if (!media) return {};
  const variants = Object.values(media.media_details?.sizes ?? {})
    .filter((size) => size.source_url && size.width > 0)
    .sort((a, b) => a.width - b.width);
  return {
    srcSet: variants.length > 1 ? variants.map((size) => `${size.source_url} ${size.width}w`).join(', ') : undefined,
    sizes: variants.length > 1 ? '(max-width: 700px) 90vw, (max-width: 1200px) 45vw, 560px' : undefined,
    width: media.media_details?.width,
    height: media.media_details?.height,
    decoding: 'async' as const,
  };
}

declare global {
  interface Window {
    vanRegenConfig?: SiteConfig;
  }
}

const pageLabels: Record<string, string> = {
  home: 'Home',
  about: 'About',
  'about-us': 'About',
  services: 'Services',
  'e-waste-recycling': 'E-Waste',
  'battery-recycling': 'Battery',
  'industrial-dismantling': 'Industrial Dismantling',
  'industrial-demolition-dismantling': 'Industrial Dismantling',
  'port-crane-dismantling': 'Port Cranes',
  sustainability: 'Sustainability',
  'social-impact': 'Social Impact',
  'rare-earth-minerals': 'Rare Earth Minerals',
  projects: 'Projects',
  contact: 'Contact',
  'contact-quote': 'Request a Quote',
};

const serviceFallbacks: ServiceDirectoryItem[] = [
  { title: 'E-Waste Recycling', excerpt: 'Responsible collection, segregation, dismantling, material recovery and recycling for obsolete electronic equipment.', icon: Recycle, image: '', slug: 'e-waste-recycling', link: '' },
  { title: 'Secure Data Destruction & IT Asset Sanitisation', excerpt: 'Structured data erasure, degaussing, physical destruction, secure handling and documentation for data-bearing equipment.', icon: ShieldCheck, image: '', slug: 'data-destruction', link: '' },
  { title: 'IT Asset Disposition & Buyback Solutions', excerpt: 'Secure assessment, collection, data sanitization, refurbishment, resale and responsible recycling for retired IT assets.', icon: Cpu, image: '', slug: 'itad-asset-buyback', link: '' },
  { title: 'Extended Producer Responsibility (EPR) Documentation', excerpt: 'Simplifying EPR compliance through organized registration support, records, certificates, reporting and audit preparation.', icon: FileCheck2, image: '', slug: 'epr-documentation', link: '' },
  { title: 'Rare Earth Minerals', excerpt: 'Responsible sourcing, recovery, assessment and recycling support for rare earth-bearing materials and end-of-life equipment.', icon: Gem, image: '', slug: 'rare-earth-minerals', link: '' },
];
const serviceIcons: Record<string, LucideIcon> = {
  'e-waste-recycling': Recycle,
  'data-destruction': ShieldCheck,
  'itad-asset-buyback': Cpu,
  'epr-documentation': FileCheck2,
  'rare-earth-minerals': Gem,
};
const serviceShortNames: Record<string, string> = {
  'e-waste-recycling': 'E-Waste',
  'data-destruction': 'Data Destruction',
  'itad-asset-buyback': 'ITAD & Buyback',
  'epr-documentation': 'EPR Documentation',
  'rare-earth-minerals': 'Rare Earth Minerals',
};
const serviceQuoteOrder = [
  'e-waste-recycling',
  'itad-asset-buyback',
  'data-destruction',
  'epr-documentation',
  'rare-earth-minerals',
];

const api = window.vanRegenConfig;
const knownPageSlugs = new Set([
  'home', 'about', 'about-us', 'services', 'e-waste-recycling', 'battery-recycling',
  'industrial-dismantling', 'industrial-demolition-dismantling', 'port-crane-dismantling',
  'sustainability', 'social-impact', 'rare-earth-minerals', 'projects', 'contact', 'contact-quote',
]);
const servicePageSlugs: Record<string, string> = {
  'e-waste-recycling': 'e-waste-recycling',
  'battery-recycling': 'battery-recycling',
  'industrial-demolition-dismantling': 'industrial-demolition-dismantling',
  'port-crane-dismantling': 'port-crane-dismantling',
  'rare-earth-minerals': 'rare-earth-minerals',
};

type ServiceFlow = {
  eyebrow: string;
  heading: string;
  summary: string;
  steps: Array<{ title: string; shortLabel: string; description: string; icon: LucideIcon }>;
};

const serviceFlows: Record<string, ServiceFlow> = {
  'e-waste-recycling': {
    eyebrow: 'OUR E-WASTE RECYCLING PROCESS',
    heading: 'Responsible recycling. Sustainable future.',
    summary: 'Give obsolete electronics a second life through systematic collection, dismantling, material recovery and responsible disposal.',
    steps: [
      { title: 'Collection & Transportation', shortLabel: 'Collect', description: 'Collect obsolete computers, laptops, servers, IT equipment, and other electronic assets from businesses and collection points.', icon: PackageCheck },
      { title: 'Inspection & Segregation', shortLabel: 'Inspect', description: 'Inspect, categorize, and separate collected materials by equipment type, composition, and recycling potential.', icon: Search },
      { title: 'Dismantling & Processing', shortLabel: 'Dismantle', description: 'Carefully dismantle equipment to separate circuit boards, cables, metals, plastics, batteries, and reusable components.', icon: Factory },
      { title: 'Material Recovery', shortLabel: 'Recover', description: 'Process valuable materials such as copper, aluminium, iron, and other recoverable resources for manufacturing reuse.', icon: Recycle },
      { title: 'Responsible Recycling & Disposal', shortLabel: 'Recycle', description: 'Direct non-recyclable and hazardous fractions to appropriate authorized treatment and disposal facilities in line with applicable regulations.', icon: Leaf },
    ],
  },
  'data-destruction': {
    eyebrow: 'OUR DATA DESTRUCTION & SANITISATION SERVICES',
    heading: 'Your data. Your security. Our responsibility.',
    summary: 'Select a service to explore controlled erasure, degaussing, physical destruction, asset sanitisation, reporting and secure handling.',
    steps: [
      { title: 'Certified Data Erasure', shortLabel: 'Erasure', description: 'Use appropriate sanitisation techniques to overwrite information on supported HDDs and SSDs according to the selected sanitisation standard.', icon: Database },
      { title: 'Degaussing', shortLabel: 'Degauss', description: 'Process compatible magnetic media using suitable degaussing equipment. This method is not suitable for SSDs or other non-magnetic storage.', icon: HardDrive },
      { title: 'Physical Data Destruction', shortLabel: 'Destruction', description: 'Use specialized shredding or crushing equipment for storage devices that require irreversible destruction and make recovery impractical.', icon: ShieldCheck },
      { title: 'IT Asset Sanitisation', shortLabel: 'Sanitize', description: 'Prepare laptops, desktops, servers and storage equipment for secure reuse, refurbishment, resale or recycling.', icon: Cpu },
      { title: 'Certificates & Reporting', shortLabel: 'Reporting', description: 'Maintain processed-device records, destruction methods, serial numbers and applicable completion certificates for organizational audits.', icon: FileCheck2 },
      { title: 'Secure Collection & Handling', shortLabel: 'Collection', description: 'Support controlled collection, inventory tracking, transportation and secure handling throughout the data destruction process.', icon: PackageCheck },
    ],
  },
  'itad-asset-buyback': {
    eyebrow: 'OUR ITAD & ASSET BUYBACK SERVICES',
    heading: 'Maximize asset value. Minimize environmental impact.',
    summary: 'Explore a secure, transparent and value-driven route from assessment and collection to responsible final disposition.',
    steps: [
      { title: 'IT Asset Assessment & Valuation', shortLabel: 'Assess', description: 'Inspect and evaluate equipment condition, specifications, age, functionality and resale potential to determine an estimated market value.', icon: Search },
      { title: 'Asset Collection & Logistics', shortLabel: 'Collect', description: 'Coordinate collection, transportation, inventory verification and handling from offices, warehouses and data centres.', icon: PackageCheck },
      { title: 'Secure Data Destruction', shortLabel: 'Sanitize', description: 'Apply appropriate data sanitization or physical destruction processes to help protect confidential business information.', icon: ShieldCheck },
      { title: 'Refurbishment & Remarketing', shortLabel: 'Refurbish', description: 'Test, repair, refurbish and prepare functional or recoverable equipment for potential resale or reuse.', icon: Cpu },
      { title: 'Responsible Recycling', shortLabel: 'Recycle', description: 'Direct equipment that cannot be economically reused to appropriate authorized channels for material recovery and sound processing.', icon: Recycle },
      { title: 'Buyback & Reporting', shortLabel: 'Report', description: 'Coordinate transparent valuation and buyback while providing relevant asset-disposition documentation for organizational records.', icon: FileCheck2 },
    ],
  },
  'epr-documentation': {
    eyebrow: 'OUR EPR DOCUMENTATION SERVICES',
    heading: 'Simplifying EPR compliance. Strengthening environmental responsibility.',
    summary: 'Select a service to explore registration, documentation, certificate management, reporting and audit support.',
    steps: [
      { title: 'EPR Registration Support', shortLabel: 'Registration', description: 'Assistance with preparing information and documentation required for applicable EPR registration through the relevant regulatory portal.', icon: ClipboardCheck },
      { title: 'Compliance Documentation', shortLabel: 'Documentation', description: 'Preparation and organization of relevant records, supporting documents, and compliance information required under applicable EPR regulations.', icon: Database },
      { title: 'Recycling Certificate Management', shortLabel: 'Certificates', description: 'Support in maintaining and organizing recycling certificates and supporting records issued by eligible registered recyclers.', icon: FileCheck2 },
      { title: 'Annual Return & Reporting Support', shortLabel: 'Reporting', description: 'Assistance with compiling relevant recycling data, EPR obligation information, and records for applicable periodic and annual reporting.', icon: PackageCheck },
      { title: 'Record Keeping & Audit Support', shortLabel: 'Audit Support', description: 'Organized documentation of collection, recycling, and material recovery activities to support compliance verification and audits.', icon: ShieldCheck },
    ],
  },
  'rare-earth-minerals': {
    eyebrow: 'RARE EARTH MATERIAL RECOVERY',
    heading: 'Recovering tomorrow’s resources from today’s e-waste.',
    summary: 'Explore responsible collection, component identification and authorised channelisation of rare-earth-bearing electronic fractions.',
    steps: [
      { title: 'Collection & Segregation', shortLabel: 'Collect', description: 'Collect electronic equipment and segregate components according to type, composition and recovery potential.', icon: PackageCheck },
      { title: 'Component Identification', shortLabel: 'Identify', description: 'Identify hard drives, motors, speakers, displays and other components that may contain rare-earth materials.', icon: Search },
      { title: 'Mechanical Separation', shortLabel: 'Separate', description: 'Use dismantling, shredding and magnetic separation to concentrate recoverable material fractions.', icon: Factory },
      { title: 'Specialist Processing', shortLabel: 'Process', description: 'Channelise concentrated fractions to authorised specialist facilities for controlled extraction and refining.', icon: Recycle },
      { title: 'Resource Reuse', shortLabel: 'Reuse', description: 'Support the responsible return of recovered materials to appropriate manufacturing supply chains.', icon: Leaf },
    ],
  },
};

const serviceFlowNames: Record<string, string> = {
  'e-waste-recycling': 'E-Waste Recycling',
  'data-destruction': 'Secure Data Destruction & IT Asset Sanitisation',
  'itad-asset-buyback': 'IT Asset Disposition & Buyback Solutions',
  'epr-documentation': 'Extended Producer Responsibility (EPR) Documentation',
  'rare-earth-minerals': 'Rare Earth Minerals',
};

const ewasteTypes: Array<{ title: string; description: string; icon: LucideIcon }> = [
  { title: 'Desktop Computers & CPUs', description: 'Outdated desktops, processors, cabinets and internal components.', icon: Cpu },
  { title: 'Laptops & Notebooks', description: 'End-of-life laptops, accessories and electronic parts.', icon: Laptop },
  { title: 'IT & Networking Equipment', description: 'Servers, routers, switches, storage devices and network hardware.', icon: Server },
  { title: 'Circuit Boards & Components', description: 'PCBs, motherboards, chips, cables and electronic assemblies.', icon: CircuitBoard },
  { title: 'Office Electronics', description: 'Monitors, printers, scanners and office electronic equipment.', icon: Printer },
  { title: 'Electronic Batteries', description: 'Eligible batteries and battery-containing equipment through appropriate channels.', icon: Battery },
];

function DataDestructionPageContent() {
  const methods = [
    { title: 'HDD Sanitisation', description: 'Magnetic drives can be sanitised using approved overwriting or physically destroyed when required.', note: 'Reusable after successful sanitisation', icon: HardDrive },
    { title: 'SSD Sanitisation', description: 'Technology-specific sanitisation such as supported cryptographic erase or device sanitisation commands may apply. Physical destruction is used when reuse is not required.', note: 'Degaussing is not suitable for SSDs', icon: Database },
    { title: 'USB Drives & Memory Cards', description: 'Portable storage devices are sanitised or physically destroyed according to condition and security requirements.', note: 'Method depends on storage technology', icon: CircuitBoard },
    { title: 'Enterprise Storage Systems', description: 'Servers, storage arrays and data-centre equipment receive systematic media identification and sanitisation.', note: 'Serial-level asset reconciliation', icon: Server },
  ];
  const workflow = [
    ['Asset Identification & Inventory', 'Record storage devices, serial numbers and asset details.'],
    ['Security Assessment', 'Evaluate storage technology, data sensitivity and sanitisation requirements.'],
    ['Method Selection', 'Select wiping, cryptographic erase, degaussing or physical destruction.'],
    ['Secure Data Processing', 'Execute the method using suitable equipment and procedures.'],
    ['Verification & Validation', 'Verify outcomes where supported and record any exceptions.'],
    ['Certification & Reporting', 'Provide completion records, device-level reports and destruction documentation.'],
  ];
  const industries = [
    ['Banking & Finance', 'Protect confidential financial and customer information.'],
    ['Healthcare', 'Safeguard sensitive patient and medical records.'],
    ['Corporate Enterprises', 'Secure business records and internal information.'],
    ['Data Centres', 'Process enterprise storage and decommissioned servers.'],
    ['Educational Institutions', 'Protect student, staff and institutional information.'],
    ['Government Organizations', 'Support secure disposal of sensitive IT assets.'],
  ];
  const reasons = [
    ['Enhanced Data Security', 'Reduce the risk of confidential information being accessed after asset disposal.'],
    ['Documented Processes', 'Maintain transparent sanitisation, destruction and processing records.'],
    ['Asset-Level Traceability', 'Track individual devices through inventory and processing reports.'],
    ['Sustainable IT Lifecycle', 'Support reuse and recycling after appropriate sanitisation.'],
    ['Secure Asset Handling', 'Control collection, transportation, storage and processing.'],
  ];

  return (
    <>
      <section className="data-overview">
        <div>
          <p className="eyebrow"><span /> WHAT IS SECURE DATA DESTRUCTION?</p>
          <h2>Deleting is not the same as eliminating data.</h2>
          <p>Secure data destruction permanently eliminates confidential information stored on electronic devices so it cannot be accessed or recovered by unauthorized individuals.</p>
          <p>IT asset sanitisation ensures storage devices are securely processed before reuse, resale, recycling or disposal.</p>
        </div>
        <div className="data-shield-graphic" aria-label="Data protection through secure sanitization">
          <div className="data-shield"><ShieldCheck size={64} /></div>
          <span className="data-shield-line line-hdd"><HardDrive size={20} /> HDD</span>
          <span className="data-shield-line line-ssd"><Database size={20} /> SSD</span>
          <span className="data-shield-line line-server"><Server size={20} /> SERVER</span>
        </div>
      </section>

      <section className="data-methods">
        <div className="data-section-heading">
          <p className="eyebrow"><span /> OUR DATA DESTRUCTION METHODS</p>
          <h2>The method follows the storage technology.</h2>
          <p>Process selection considers device type, condition, security requirements and intended end use.</p>
        </div>
        <div className="data-method-grid">{methods.map(({ title, description, note, icon: Icon }, index) => (
          <article key={title}><span>0{index + 1}</span><Icon size={29} /><h3>{title}</h3><p>{description}</p><small>{note}</small></article>
        ))}</div>
        <div className="data-method-warning"><ShieldCheck size={21} /><p><strong>Important:</strong> Degaussing is not suitable for SSDs or flash storage. Crushing alone may not render all data unrecoverable; agree an appropriate method and verification for each device.</p></div>
      </section>

      <section className="data-workflow">
        <div className="data-section-heading">
          <p className="eyebrow light"><span /> OUR SECURE DATA DESTRUCTION WORKFLOW</p>
          <h2>Every device is identified, processed and recorded.</h2>
        </div>
        <ol>{workflow.map(([title, description], index) => <li key={title}><span>0{index + 1}</span><h3>{title}</h3><p>{description}</p></li>)}</ol>
      </section>

      <section className="data-industries">
        <div className="data-section-heading">
          <p className="eyebrow"><span /> INDUSTRIES WE SERVE</p>
          <h2>Sensitive information, protected across sectors.</h2>
        </div>
        <div className="data-industry-grid">{industries.map(([title, description]) => (
          <article key={title}><ShieldCheck size={19} /><div><h3>{title}</h3><p>{description}</p></div></article>
        ))}</div>
      </section>

      <section className="data-reasons">
        <div>
          <p className="eyebrow light"><span /> WHY CHOOSE OUR SERVICES?</p>
          <h2>Accountability continues after the last login.</h2>
        </div>
        <div className="data-reason-grid">{reasons.map(([title, description]) => (
          <article key={title}><Check size={17} /><div><h3>{title}</h3><p>{description}</p></div></article>
        ))}</div>
      </section>

      <section className="data-standards">
        <div className="data-section-heading">
          <p className="eyebrow"><span /> STANDARDS & BEST PRACTICES</p>
          <h2>Methods aligned to the applicable requirement.</h2>
          <p>References do not automatically imply certification or accreditation. The selected standard, method, evidence and scope must be confirmed for each project.</p>
        </div>
        <div className="data-standard-grid">
          <article><FileCheck2 size={24} /><strong>NIST SP 800-88 Rev. 2</strong><span>Guidelines for Media Sanitization</span></article>
          <article><ShieldCheck size={24} /><strong>ISO/IEC 27001</strong><span>Information Security Management Systems</span></article>
          <article><HardDrive size={24} /><strong>ISO/IEC 27040</strong><span>Storage Security Guidance</span></article>
          <article><ClipboardCheck size={24} /><strong>Secure Chain of Custody</strong><span>Documented tracking and device control</span></article>
        </div>
      </section>

      <section className="data-goodbye">
        <div>
          <p className="eyebrow light"><span /> GIVE YOUR DATA A SECURE GOODBYE</p>
          <h2>Protect information through its final disposition.</h2>
          <p>Equipment may have reached the end of its useful life, but data-security responsibilities continue. Choose a controlled lifecycle with traceable sanitization and responsible downstream processing.</p>
        </div>
        <div className="data-goodbye-graphic" aria-label="Secure IT lifecycle">
          <div><Database size={25} /><span>IDENTIFY</span></div>
          <ArrowRight size={18} />
          <div><ShieldCheck size={25} /><span>SANITIZE</span></div>
          <ArrowRight size={18} />
          <div><FileCheck2 size={25} /><span>VERIFY</span></div>
        </div>
      </section>
    </>
  );
}

function RareEarthPageContent() {
  const sources = [
    ['Computer hard drives', 'Neodymium, dysprosium, praseodymium', 'High-strength permanent magnets'],
    ['Smartphones', 'Neodymium, praseodymium, dysprosium', 'Speakers, vibration motors and components'],
    ['Laptops', 'Neodymium, lanthanum, cerium', 'Speakers, batteries and display components'],
    ['LED and television displays', 'Europium, terbium, yttrium', 'Applicable phosphors and colour production'],
    ['Audio equipment', 'Neodymium, samarium', 'High-performance speaker magnets'],
    ['Electric motors', 'Neodymium, dysprosium, samarium', 'Permanent magnets and motor performance'],
  ];
  const elements = [
    ['Neodymium', 'Nd', 'Permanent magnets', 'Hard drives, speakers and motors'],
    ['Dysprosium', 'Dy', 'Heat-resistant magnets', 'High-performance magnetic applications'],
    ['Praseodymium', 'Pr', 'Specialist magnets and alloys', 'Often recovered alongside neodymium'],
    ['Lanthanum', 'La', 'Optical and battery materials', 'Optical glass and rechargeable batteries'],
    ['Cerium', 'Ce', 'Polishing and optics', 'Glass polishing and specialised components'],
    ['Terbium', 'Tb', 'Display phosphors', 'Displays and specialised magnetic materials'],
    ['Europium', 'Eu', 'Display and lighting', 'Red and blue phosphors'],
    ['Yttrium', 'Y', 'Phosphors and ceramics', 'Displays, lighting and specialist ceramics'],
  ];
  const recovery = [
    ['Collection & segregation', 'Collect and categorise equipment according to type, composition and recovery potential.', PackageCheck],
    ['Dismantling & identification', 'Separate drives, motors, speakers, boards and display components for assessment.', Search],
    ['Mechanical separation', 'Use suitable dismantling, shredding, screening and magnetic separation techniques.', Factory],
    ['Material concentration', 'Concentrate magnet, phosphor and rare-earth-containing fractions for specialist processing.', CircuitBoard],
    ['Controlled extraction', 'Authorised facilities may use hydrometallurgical or pyrometallurgical processing.', Recycle],
    ['Purification & refining', 'Separate and refine usable rare-earth compounds or metals through specialist methods.', ClipboardCheck],
    ['Resource reuse', 'Route recovered materials toward appropriate manufacturing and industrial supply chains.', Leaf],
  ] as const;
  const benefits = [
    ['Conserve natural resources', 'Reduce dependence on newly mined rare-earth materials by recovering value from discarded electronics.', Sprout],
    ['Reduce environmental impact', 'Support responsible handling and avoid uncontrolled disposal of complex electronic equipment.', Leaf],
    ['Strengthen the circular economy', 'Convert e-waste into secondary raw materials for use in new manufacturing cycles.', Recycle],
    ['Support domestic supply chains', 'Create opportunities for secondary material recovery across electronics and industrial sectors.', Factory],
  ] as const;

  return (
    <>
      <section className="rare-earth-overview">
        <div>
          <p className="eyebrow"><span /> WHAT ARE RARE EARTH ELEMENTS?</p>
          <h2>Seventeen elements. Essential to modern technology.</h2>
          <p>Rare Earth Elements are a group of 17 metallic elements used because of their unique magnetic, optical, electrical and chemical properties. They may not always be rare in the Earth’s crust, but economically viable deposits can be difficult to find and process.</p>
        </div>
        <div className="rare-earth-element-summary" aria-label="Rare earth element categories">
          <article><strong>17</strong><span>Total rare earth elements</span></article>
          <article><strong>Light</strong><span>Lanthanum through gadolinium</span></article>
          <article><strong>Heavy</strong><span>Terbium through lutetium</span></article>
          <article><strong>Additional</strong><span>Scandium and yttrium</span></article>
        </div>
      </section>

      <section className="rare-earth-sources">
        <div className="rare-earth-section-heading">
          <p className="eyebrow"><span /> WHERE ARE THEY FOUND?</p>
          <h2>Critical materials are hidden in everyday electronics.</h2>
          <p>Actual composition varies by manufacturer, model and product generation. Not every device contains the same elements.</p>
        </div>
        <div className="rare-earth-source-table" role="table" aria-label="Rare earth elements found in electronic equipment">
          <div className="rare-earth-source-row rare-earth-source-header" role="row"><strong>Electronic equipment</strong><strong>Potential elements</strong><strong>Typical application</strong></div>
          {sources.map(([equipment, elementsFound, application]) => (
            <div className="rare-earth-source-row" role="row" key={equipment}><span>{equipment}</span><span>{elementsFound}</span><span>{application}</span></div>
          ))}
        </div>
      </section>

      <section className="rare-earth-elements">
        <div className="rare-earth-section-heading">
          <p className="eyebrow"><span /> EXPLORE THE ELEMENTS</p>
          <h2>Eight valuable elements connected to e-waste recovery.</h2>
        </div>
        <div className="rare-earth-element-grid">
          {elements.map(([name, symbol, use, detail], index) => (
            <article key={name}>
              <span className="rare-earth-element-number">0{index + 1}</span>
              <div className="rare-earth-element-symbol">{symbol}</div>
              <h3>{name}</h3>
              <strong>{use}</strong>
              <p>{detail}</p>
            </article>
          ))}
        </div>
      </section>

      <section className="rare-earth-process">
        <div className="rare-earth-section-heading">
          <p className="eyebrow light"><span /> HOW RECOVERY WORKS</p>
          <h2>A controlled route from collection to specialist processing.</h2>
          <p>Rare-earth recovery requires trained personnel, controlled facilities and appropriate environmental safeguards. VAN REGEN focuses on responsible collection and channelisation; extraction and refining should only be described as an in-house capability if the required specialist facilities are actually operated.</p>
        </div>
        <ol>
          {recovery.map(([title, description, Icon], index) => (
            <li key={title}><span>0{index + 1}</span><Icon size={25} /><h3>{title}</h3><p>{description}</p></li>
          ))}
        </ol>
      </section>

      <section className="rare-earth-importance">
        <div>
          <p className="eyebrow light"><span /> WHY RECOVERY MATTERS</p>
          <h2>Turn complex waste into future material value.</h2>
        </div>
        <div className="rare-earth-benefit-grid">
          {benefits.map(([title, description, Icon]) => (
            <article key={title}><Icon size={25} /><h3>{title}</h3><p>{description}</p></article>
          ))}
        </div>
      </section>

      <section className="rare-earth-regulation">
        <div>
          <p className="eyebrow"><span /> INDIA E-WASTE MANAGEMENT</p>
          <h2>Responsible processing within the regulatory framework.</h2>
          <p>India’s E-Waste (Management) Rules, 2022 establish an Extended Producer Responsibility framework for producers, manufacturers, refurbishers and recyclers of specified equipment. Registered recyclers maintain collection and recycling records, and waste fractions must be channelised appropriately.</p>
          <p>Waste batteries are governed separately under the Battery Waste Management Rules, 2022.</p>
        </div>
        <aside>
          <ShieldCheck size={34} />
          <h3>Controlled channelisation</h3>
          <p>Material fractions should move to authorised recyclers or appropriately permitted specialist processing facilities, with records maintained for traceability.</p>
          <a href="https://www.eprewaste.cpcb.gov.in/" target="_blank" rel="noreferrer">View CPCB E-Waste portal <ArrowUpRight size={14} /></a>
        </aside>
      </section>

      <section className="rare-earth-approach">
        <div>
          <p className="eyebrow light"><span /> VAN REGEN’S APPROACH</p>
          <h2>Responsible collection. Specialist recovery channels.</h2>
          <p>VAN REGEN can help identify, segregate and responsibly route rare-earth-bearing components through appropriate e-waste and authorised recycling channels. This protects material value while keeping claims accurate and aligned with actual operating capabilities.</p>
          <ul>
            <li><Check size={16} /> Responsible collection of discarded electronic equipment</li>
            <li><Check size={16} /> Identification and segregation of valuable components</li>
            <li><Check size={16} /> Recovery of reusable fractions through appropriate channels</li>
            <li><Check size={16} /> Controlled handling of rare-earth-containing components</li>
            <li><Check size={16} /> Circular resource conservation and traceable processing</li>
          </ul>
        </div>
        <div className="rare-earth-cta">
          <Database size={42} />
          <h3>Turn electronic waste into valuable resources.</h3>
          <p>Partner with VAN REGEN for responsible collection and sustainable material recovery.</p>
          <a className="button button-lime" href="/contact/">Get in Touch <ArrowRight size={16} /></a>
        </div>
      </section>
    </>
  );
}

function EwastePageContent() {
  const benefits = [
    ['Resource Conservation', 'Recovers valuable metals and materials, reducing dependence on virgin raw materials.'],
    ['Reduced Landfill Waste', 'Diverts electronic waste away from inappropriate disposal.'],
    ['Lower Environmental Impact', 'Supports responsible handling of hazardous electronic components.'],
    ['Carbon Footprint Reduction', 'Material recovery can reduce emissions linked to extracting and processing virgin resources.'],
    ['Circular Economy', 'Gives recovered materials an opportunity to return to the manufacturing cycle.'],
  ];
  return (
    <>
      <section className="ewaste-materials">
        <div className="ewaste-section-heading">
          <p className="eyebrow"><span /> TYPES OF E-WASTE WE RECYCLE</p>
          <h2>Electronics handled with clarity and care.</h2>
          <p>Acceptance is confirmed for each project based on equipment type, condition, quantity and applicable handling requirements.</p>
        </div>
        <div className="ewaste-material-grid">{ewasteTypes.map(({ title, description, icon: Icon }, index) => (
          <article key={title}>
            <span className="ewaste-material-number">0{index + 1}</span>
            <span className="ewaste-material-icon"><Icon size={28} /></span>
            <h3>{title}</h3>
            <p>{description}</p>
          </article>
        ))}</div>
      </section>

      <section className="ewaste-impact">
        <div className="ewaste-impact-copy">
          <p className="eyebrow light"><span /> ENVIRONMENTAL IMPACT</p>
          <h2>From discarded equipment to useful resources.</h2>
          <p>Recycling electronic waste is more than waste management. It conserves natural resources, reduces pollution and helps build a circular economy.</p>
          <div className="ewaste-impact-symbol" aria-hidden="true"><Recycle size={58} /><span>RECOVER</span><span>REUSE</span><span>RECYCLE</span></div>
        </div>
        <div className="ewaste-benefits">{benefits.map(([title, description], index) => (
          <article key={title}><span>0{index + 1}</span><div><h3>{title}</h3><p>{description}</p></div></article>
        ))}</div>
      </section>

      <section className="ewaste-consultation">
        <div className="ewaste-future-copy">
          <p className="eyebrow light"><span /> BUILDING A GREENER TOMORROW</p>
          <h2>Turn electronic waste into valuable resources.</h2>
          <p>Every responsibly recycled device helps conserve resources, reduce inappropriate disposal and keep useful materials moving through the economy.</p>
        </div>
        <div className="ewaste-resource-cycle" aria-label="Electronic resource recovery cycle">
          <div className="resource-cycle-center"><Recycle size={42} /><strong>VALUE<br />RECOVERED</strong></div>
          <div className="resource-cycle-item cycle-collect"><PackageCheck size={23} /><span>COLLECT</span></div>
          <div className="resource-cycle-item cycle-recover"><Factory size={23} /><span>RECOVER</span></div>
          <div className="resource-cycle-item cycle-return"><Sprout size={23} /><span>RETURN</span></div>
        </div>
      </section>
    </>
  );
}

function EprPageContent() {
  const documents = [
    ['EPR Registration Details', 'Records of applicable regulatory registration'],
    ['Business Registration Documents', 'Company identity and legal information'],
    ['Product & E-Waste Details', 'Product categories and applicable quantities'],
    ['EPR Target Records', 'Tracking of applicable recycling obligations'],
    ['Recycling Certificates', 'Evidence of eligible recycling activities'],
    ['Collection Records', 'Documentation of collected electronic waste'],
    ['Annual Returns', 'Periodic compliance reporting'],
    ['Supporting Invoices & Agreements', 'Transaction and recycler documentation'],
  ];
  const audiences = [
    ['Producers', 'Businesses manufacturing electrical and electronic equipment.', Factory],
    ['Importers', 'Businesses importing covered electronic products into India.', PackageCheck],
    ['Brand Owners', 'Businesses marketing covered products under their own brand.', Cpu],
    ['Registered Recyclers', 'Businesses involved in authorized e-waste recycling and related documentation.', Recycle],
  ] as const;
  const workflow = [
    ['Requirement Assessment', 'Understand your business category, products, and applicable EPR obligations.'],
    ['Document Collection', 'Gather business information, product details, and supporting records.'],
    ['Documentation Preparation', 'Organize information and prepare relevant compliance documentation.'],
    ['Compliance Tracking', 'Track applicable targets, recycling records, and supporting certificates.'],
    ['Reporting & Record Maintenance', 'Support reporting requirements and maintain organized records.'],
  ];
  const benefits = [
    ['Regulatory Compliance', 'Supports adherence to applicable environmental regulations.'],
    ['Transparency', 'Maintains clear records of recycling and waste-management activities.'],
    ['Improved Accountability', 'Helps businesses monitor their EPR responsibilities.'],
    ['Audit Readiness', 'Keeps supporting documents organized and accessible.'],
    ['Sustainability Reporting', 'Demonstrates environmental responsibility through documented recycling activities.'],
  ];

  return (
    <>
      <section className="epr-framework">
        <div>
          <p className="eyebrow"><span /> WHAT IS EPR?</p>
          <h2>Accountability beyond the point of sale.</h2>
          <p>Extended Producer Responsibility is a policy approach under which producers are responsible for ensuring the environmentally sound management of products and packaging after their useful life.</p>
        </div>
        <aside>
          <ShieldCheck size={34} />
          <h3>E-Waste (Management) Rules, 2022</h3>
          <p>In India, e-waste EPR requirements are primarily governed by these rules, subsequent amendments and applicable CPCB guidelines.</p>
          <small>Applicability and obligations should be confirmed for each entity and reporting period.</small>
        </aside>
      </section>

      <section className="epr-records">
        <div className="epr-section-heading">
          <p className="eyebrow"><span /> KEY EPR DOCUMENTS & RECORDS</p>
          <h2>An organized evidence trail for compliance.</h2>
          <p>Relevant documentation is organized according to business category and applicable regulatory requirements.</p>
        </div>
        <div className="epr-document-table" role="table" aria-label="Key EPR documents and purposes">
          <div className="epr-document-row epr-document-header" role="row"><strong role="columnheader">Documentation</strong><strong role="columnheader">Purpose</strong></div>
          {documents.map(([name, purpose]) => <div className="epr-document-row" role="row" key={name}><span role="cell">{name}</span><span role="cell">{purpose}</span></div>)}
        </div>
      </section>

      <section className="epr-audiences">
        <div className="epr-section-heading">
          <p className="eyebrow"><span /> WHO NEEDS EPR SUPPORT?</p>
          <h2>Documentation shaped around your role.</h2>
        </div>
        <div className="epr-audience-grid">{audiences.map(([title, description, Icon], index) => (
          <article key={title}><span>0{index + 1}</span><Icon size={28} /><h3>{title}</h3><p>{description}</p></article>
        ))}</div>
      </section>

      <section className="epr-workflow">
        <div className="epr-section-heading">
          <p className="eyebrow light"><span /> OUR EPR COMPLIANCE WORKFLOW</p>
          <h2>From requirement assessment to maintained records.</h2>
        </div>
        <ol>{workflow.map(([title, description], index) => <li key={title}><span>0{index + 1}</span><h3>{title}</h3><p>{description}</p></li>)}</ol>
      </section>

      <section className="epr-benefits">
        <div>
          <p className="eyebrow"><span /> BENEFITS OF PROPER EPR DOCUMENTATION</p>
          <h2>Compliance that is clearer, traceable and audit-ready.</h2>
        </div>
        <div className="epr-benefit-grid">{benefits.map(([title, description]) => (
          <article key={title}><Check size={17} /><div><h3>{title}</h3><p>{description}</p></div></article>
        ))}</div>
      </section>

      <section className="epr-closing">
        <div className="epr-closing-copy">
          <p className="eyebrow light"><span /> NEED ASSISTANCE WITH EPR DOCUMENTATION?</p>
          <h2>Let’s make environmental compliance simpler and more transparent.</h2>
          <p>Managing EPR requirements does not have to be complicated. Our documentation and compliance support helps organize responsibilities and maintain accurate records for a more sustainable electronics lifecycle.</p>
        </div>
        <div className="epr-compliance-graphic" aria-label="EPR documentation organized for compliance">
          <div className="epr-file-stack">
            <span className="epr-file-back" />
            <span className="epr-file-mid" />
            <div className="epr-file-front">
              <FileCheck2 size={42} />
              <strong>EPR</strong>
              <span>DOCUMENTATION</span>
              <i><Check size={13} /> RECORDS</i>
              <i><Check size={13} /> REPORTING</i>
              <i><Check size={13} /> CERTIFICATES</i>
            </div>
          </div>
          <div className="epr-compliance-seal"><ShieldCheck size={32} /><span>COMPLIANCE<br />READY</span></div>
        </div>
      </section>
    </>
  );
}

function ItadPageContent() {
  const [activeOutcome, setActiveOutcome] = useState(0);
  const assets = [
    { title: 'Desktop Computers', description: 'Office desktops, workstations and CPUs.', icon: Cpu },
    { title: 'Laptops & Notebooks', description: 'Corporate laptops, notebooks and accessories.', icon: Laptop },
    { title: 'Servers & Storage', description: 'Rack servers, storage systems and server components.', icon: Server },
    { title: 'Networking Equipment', description: 'Routers, switches, firewalls and network devices.', icon: Database },
    { title: 'Office IT Equipment', description: 'Monitors, printers, scanners and peripherals.', icon: Printer },
    { title: 'IT Components', description: 'Hard drives, SSDs, RAM, motherboards and components.', icon: CircuitBoard },
  ];
  const process = [
    ['Share Your Asset Inventory', 'Provide equipment details, quantities, specifications and available asset lists.'],
    ['Asset Inspection & Evaluation', 'Assess equipment condition, functionality, specifications and market value.'],
    ['Buyback Quotation', 'Receive an estimated quotation based on condition and resale potential.'],
    ['Collection & Secure Handling', 'Coordinate pickup, inventory verification and secure transportation.'],
    ['Data Sanitization & Processing', 'Perform appropriate sanitization, testing, refurbishment or recycling.'],
    ['Settlement & Documentation', 'Complete agreed settlement and provide transaction and disposition records.'],
  ];
  const industries = [
    'IT & Software Companies', 'Banking & Financial Institutions', 'Educational Institutions',
    'Manufacturing & Industrial Organizations', 'Healthcare Organizations', 'Corporate Offices & Enterprises',
    'Data Centres & Cloud Infrastructure Providers', 'Government & Public Sector Organizations',
  ];
  const outcomes = [
    { title: 'Recover value', label: 'VALUATION', description: 'Identify reusable, remarketable and component value from retired assets before materials are processed.', icon: IndianRupee },
    { title: 'Protect data', label: 'SECURITY', description: 'Apply the agreed sanitization or destruction controls to data-bearing equipment and storage media.', icon: ShieldCheck },
    { title: 'Extend lifecycle', label: 'REUSE', description: 'Test, refurbish and remarket suitable equipment to keep products in productive use for longer.', icon: Cpu },
    { title: 'Recover materials', label: 'RECYCLING', description: 'Route non-reusable equipment through authorized recycling channels for responsible material recovery.', icon: Recycle },
  ];
  const ActiveOutcomeIcon = outcomes[activeOutcome].icon;

  return (
    <>
      <section className="itad-overview">
        <div>
          <p className="eyebrow"><span /> WHAT IS IT ASSET DISPOSITION?</p>
          <h2>Lifecycle management that protects value and data.</h2>
          <p>IT Asset Disposition is the secure and responsible process of managing equipment that has reached the end of its operational lifecycle or is no longer required by an organization.</p>
          <p>Instead of allowing unused equipment to become electronic waste, ITAD focuses on value recovery through reuse, refurbishment, resale and responsible recycling.</p>
        </div>
        <div className="itad-value-orbit" aria-label="ITAD value recovery cycle">
          <div className="itad-value-center"><IndianRupee size={39} /><strong>ASSET<br />VALUE</strong></div>
          <span className="orbit-security"><ShieldCheck size={21} /> SECURITY</span>
          <span className="orbit-reuse"><Recycle size={21} /> REUSE</span>
          <span className="orbit-data"><Database size={21} /> DATA</span>
        </div>
      </section>

      <section className="itad-assets">
        <div className="itad-section-heading">
          <p className="eyebrow"><span /> IT ASSETS WE ACCEPT</p>
          <h2>Disposition solutions for enterprise IT equipment.</h2>
          <p>Acceptance and valuation depend on the asset type, quantity, age, condition, specifications and project requirements.</p>
        </div>
        <div className="itad-asset-grid">{assets.map(({ title, description, icon: Icon }, index) => (
          <article key={title}><span>0{index + 1}</span><Icon size={29} /><h3>{title}</h3><p>{description}</p></article>
        ))}</div>
      </section>

      <section className="itad-buyback-process">
        <div className="itad-section-heading">
          <p className="eyebrow light"><span /> OUR IT ASSET BUYBACK PROCESS</p>
          <h2>A transparent route from inventory to settlement.</h2>
        </div>
        <ol>{process.map(([title, description], index) => <li key={title}><span>0{index + 1}</span><h3>{title}</h3><p>{description}</p></li>)}</ol>
      </section>

      <section className="itad-reasons">
        <div className="itad-section-heading">
          <p className="eyebrow"><span /> WHY CHOOSE OUR ITAD SOLUTIONS?</p>
          <h2>Value recovery without losing control.</h2>
        </div>
        <div className="itad-reason-grid">
          <article><IndianRupee size={24} /><h3>Maximum Value Recovery</h3><p>Recover financial value from surplus and obsolete IT assets.</p></article>
          <article><ShieldCheck size={24} /><h3>Data Security</h3><p>Protect information through appropriate documented sanitization.</p></article>
          <article><Recycle size={24} /><h3>Responsible Recycling</h3><p>Promote reuse and responsible recycling of end-of-life electronics.</p></article>
          <article><FileCheck2 size={24} /><h3>Transparent Documentation</h3><p>Maintain records of asset collection, processing and disposition.</p></article>
        </div>
      </section>

      <section className="itad-industries">
        <div className="itad-industries-copy">
          <p className="eyebrow light"><span /> INDUSTRIES WE SERVE</p>
          <h2>ITAD support across complex operating environments.</h2>
        </div>
        <ul>{industries.map((industry) => <li key={industry}><Check size={15} /> {industry}</li>)}</ul>
      </section>

      <section className="itad-quote">
        <div className="itad-quote-copy">
          <p className="eyebrow light"><span /> FROM RETIRED ASSETS TO RECOVERED VALUE</p>
          <h2>One asset lifecycle. Four measurable outcomes.</h2>
          <p>Select an outcome to explore how ITAD balances financial recovery, data protection, reuse and responsible material recovery.</p>
        </div>
        <div className="itad-outcome-graphic">
          <div className="itad-outcome-selector" role="tablist" aria-label="ITAD value outcomes">
            {outcomes.map((outcome, index) => {
              const Icon = outcome.icon;
              return <button
                type="button"
                role="tab"
                aria-selected={activeOutcome === index}
                className={activeOutcome === index ? 'is-active' : ''}
                key={outcome.title}
                onClick={() => setActiveOutcome(index)}
              ><Icon size={21} /><span>{outcome.label}</span></button>;
            })}
          </div>
          <div className="itad-outcome-display" role="tabpanel" aria-live="polite">
            <div className="itad-outcome-icon"><ActiveOutcomeIcon size={38} /></div>
            <span>OUTCOME 0{activeOutcome + 1}</span>
            <h3>{outcomes[activeOutcome].title}</h3>
            <p>{outcomes[activeOutcome].description}</p>
          </div>
        </div>
      </section>
    </>
  );
}

const defaultServiceFlow: ServiceFlow = {
  eyebrow: 'INTERACTIVE SERVICE FLOW',
  heading: 'Explore our controlled project sequence.',
  summary: 'Select a stage to see how the project progresses from initial assessment to closeout.',
  steps: [
    { title: 'Project assessment', shortLabel: 'Assess', description: 'Review the material, site, quantity, objectives and project-specific constraints.', icon: Search },
    { title: 'Scope & controls', shortLabel: 'Plan', description: 'Define the work sequence, logistics, safety controls and required documentation.', icon: ClipboardCheck },
    { title: 'Project execution', shortLabel: 'Execute', description: 'Deliver the agreed work under coordinated supervision and controlled handovers.', icon: Factory },
    { title: 'Resource recovery', shortLabel: 'Recover', description: 'Separate and direct materials toward suitable reuse, recovery or treatment channels.', icon: Recycle },
    { title: 'Closeout', shortLabel: 'Close', description: 'Reconcile material and provide the agreed records and project outcome summary.', icon: FileCheck2 },
  ],
};

function contactStageUrl(serviceName: string, stageName: string, description: string): string {
  const params = new URLSearchParams({
    service: serviceName,
    message: `I would like to discuss ${stageName}.\n\n${description}`,
  });
  return `${pageUrl('contact')}?${params.toString()}`;
}

function readInquiryPrefill(): Partial<Pick<Inquiry, 'services' | 'message'>> {
  const params = new URLSearchParams(window.location.search);
  const service = params.get('service')?.trim();
  const message = params.get('message')?.trim();
  return {
    ...(service ? { services: [{ service, products: [{ product: '', quantity: '1' }] }] } : {}),
    ...(message ? { message } : {}),
  };
}

function InteractiveServiceFlow({ slug, serviceName }: { slug: string; serviceName: string }) {
  const [activeStep, setActiveStep] = useState(0);
  const flow = serviceFlows[slug] ?? defaultServiceFlow;
  const active = flow.steps[activeStep];
  const ActiveIcon = active.icon;

  return (
    <section className={`interactive-service-flow flow-${slug}`} id="interactive-service-flow" aria-labelledby={`service-flow-${slug}`}>
      <div className="service-flow-intro">
        <p className="eyebrow"><span /> {flow.eyebrow}</p>
        <h2 id={`service-flow-${slug}`}>{flow.heading}</h2>
        <p>{flow.summary}</p>
      </div>
      <div className="service-flow-layout">
        <div className={`service-flow-track${flow.steps.length === 6 ? ' is-six-step' : ''}`} role="tablist" aria-label={`${cleanText(pageLabels[slug] ?? 'Service')} process stages`}>
          {flow.steps.map((step, index) => {
            const Icon = step.icon;
            const isActive = index === activeStep;
            return <button
              className={`service-flow-step${isActive ? ' is-active' : ''}`}
              type="button"
              role="tab"
              aria-selected={isActive}
              aria-controls="service-flow-panel"
              id={`service-flow-tab-${index}`}
              tabIndex={isActive ? 0 : -1}
              key={step.title}
              onClick={() => setActiveStep(index)}
              onKeyDown={(event) => {
                if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
                event.preventDefault();
                const nextIndex = event.key === 'Home'
                  ? 0
                  : event.key === 'End'
                    ? flow.steps.length - 1
                    : (index + (event.key === 'ArrowRight' ? 1 : -1) + flow.steps.length) % flow.steps.length;
                setActiveStep(nextIndex);
                requestAnimationFrame(() => document.getElementById(`service-flow-tab-${nextIndex}`)?.focus());
              }}
            >
              <span className="service-flow-node"><Icon size={22} /></span>
              <span className="service-flow-number">0{index + 1}</span>
              <strong>{step.shortLabel}</strong>
            </button>;
          })}
        </div>
        <div className="service-flow-panel" role="tabpanel" id="service-flow-panel" aria-labelledby={`service-flow-tab-${activeStep}`} aria-live="polite">
          <div className="service-flow-panel-icon"><ActiveIcon size={34} /></div>
          <div>
            <span>STAGE 0{activeStep + 1} OF 0{flow.steps.length}</span>
            <h3>{active.title}</h3>
            <p>{active.description}</p>
          </div>
          <a href={contactStageUrl(serviceName, active.title, active.description)}>Discuss this stage <ArrowUpRight size={15} /></a>
        </div>
      </div>
    </section>
  );
}

function ProjectCard({ project }: { project: WordPressItem }) {
  const media = project._embedded?.['wp:featuredmedia']?.[0];
  const projectPhotos = Array.isArray(project.meta?.vanregen_project_gallery) ? project.meta.vanregen_project_gallery : [];
  const coverImage = media?.source_url ?? projectPhotos[0];
  const summary = cleanText(project.excerpt.rendered || project.content.rendered).slice(0, 170);

  return (
    <a className="project-card" href={project.link}>
      {coverImage && <img className="project-card-image" src={coverImage} alt={media?.alt_text || cleanText(project.title.rendered)} loading="lazy" {...imageAttributes(media)} />}
      <div className="project-card-copy">
        <h3>{cleanText(project.title.rendered)}</h3>
        {summary && <p>{summary}</p>}
        <span className="project-card-link">View project <ArrowUpRight size={16} /></span>
      </div>
    </a>
  );
}

function LogoCarousel({
  title,
  eyebrow,
  description,
  items,
  reducedMotion,
}: {
  title: string;
  eyebrow: string;
  description: string;
  items: NetworkLogoItem[];
  reducedMotion: boolean;
}) {
  const viewportRef = useRef<HTMLDivElement>(null);
  const [paused, setPaused] = useState(false);
  const visibleItems = items.filter((item) => item._embedded?.['wp:featuredmedia']?.[0]?.source_url);
  const scroll = (direction: number) => {
    const viewport = viewportRef.current;
    if (!viewport) return;
    const nextLeft = direction > 0
      ? viewport.scrollLeft + viewport.clientWidth * 0.8
      : viewport.scrollLeft - viewport.clientWidth * 0.8;
    const atEnd = viewport.scrollLeft + viewport.clientWidth >= viewport.scrollWidth - 4;
    viewport.scrollTo({
      left: direction > 0 && atEnd ? 0 : Math.max(0, nextLeft),
      behavior: reducedMotion ? 'auto' : 'smooth',
    });
  };

  useEffect(() => {
    if (paused || reducedMotion || visibleItems.length < 2) return;
    const timer = window.setInterval(() => scroll(1), 5000);
    return () => window.clearInterval(timer);
  }, [paused, reducedMotion, visibleItems.length]);

  if (visibleItems.length === 0) return null;

  return <section className="network-logo-section">
    <div className="network-logo-heading">
      <p className="eyebrow"><span /> {eyebrow}</p>
      <h2>{title}</h2>
      <p>{description}</p>
    </div>
    <div
      className="network-logo-carousel"
      role="region"
      aria-roledescription="carousel"
      aria-label={`${title} logos`}
      onMouseEnter={() => setPaused(true)}
      onMouseLeave={() => setPaused(false)}
      onFocus={() => setPaused(true)}
      onBlur={() => setPaused(false)}
    >
      <div className="network-logo-viewport" ref={viewportRef}>
        {visibleItems.map((item) => {
          const name = cleanText(item.title.rendered);
          const image = item._embedded?.['wp:featuredmedia']?.[0];
          const website = typeof item.meta?.vanregen_network_url === 'string' ? item.meta.vanregen_network_url.trim() : '';
          const content = <>
            <img src={image?.source_url} alt={image?.alt_text || `${name} logo`} loading="lazy" {...imageAttributes(image)} />
            <span>{name}</span>
          </>;
          return website
            ? <a className="network-logo-card" href={website} target="_blank" rel="noopener noreferrer" key={item.id} aria-label={`Visit ${name} website (opens in a new tab)`}>{content}<ArrowUpRight size={16} aria-hidden="true" /></a>
            : <div className="network-logo-card" key={item.id}>{content}</div>;
        })}
      </div>
      {visibleItems.length > 1 && <div className="network-logo-controls">
        <button type="button" onClick={() => scroll(-1)} aria-label="Previous logos"><ChevronLeft size={20} aria-hidden="true" /></button>
        <button type="button" onClick={() => scroll(1)} aria-label="Next logos"><ChevronRight size={20} aria-hidden="true" /></button>
      </div>}
    </div>
  </section>;
}

function PhotoCarousel({ title, photos }: { title: string; photos: string[] }) {
  const [index, setIndex] = useState(0);
  const touchStart = useRef<{ x: number; y: number } | null>(null);
  const activeIndex = Math.min(index, photos.length - 1);
  const move = (offset: number) => setIndex((current) => (Math.min(current, photos.length - 1) + offset + photos.length) % photos.length);

  return <div
    className="photo-carousel"
    role="region"
    aria-roledescription="carousel"
    aria-label={`${title} photos`}
    tabIndex={0}
    onKeyDown={(event) => {
      if (photos.length < 2) return;
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        move(event.key === 'ArrowLeft' ? -1 : 1);
      }
    }}
  >
    <div
      className="photo-carousel-viewport"
      onTouchStart={(event) => {
        const touch = event.touches[0];
        touchStart.current = { x: touch.clientX, y: touch.clientY };
      }}
      onTouchEnd={(event) => {
        const start = touchStart.current;
        touchStart.current = null;
        if (!start || photos.length < 2) return;
        const touch = event.changedTouches[0];
        const deltaX = touch.clientX - start.x;
        const deltaY = touch.clientY - start.y;
        if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) move(deltaX < 0 ? 1 : -1);
      }}
      onTouchCancel={() => { touchStart.current = null; }}
    >
      <div className="photo-carousel-track" style={{ transform: `translateX(-${activeIndex * 100}%)` }}>
        {photos.map((url, photoIndex) => <figure
          className="photo-carousel-slide"
          key={`${url}-${photoIndex}`}
          role="group"
          aria-roledescription="slide"
          aria-label={`${photoIndex + 1} of ${photos.length}`}
          aria-hidden={photoIndex !== activeIndex}
        >
          <img src={url} alt={`${title} photo ${photoIndex + 1}`} loading={photoIndex === 0 ? 'eager' : 'lazy'} draggable={false} />
        </figure>)}
      </div>
    </div>
    {photos.length > 1 && <div className="photo-carousel-controls">
      <button type="button" onClick={() => move(-1)} aria-label="Previous photo"><ChevronLeft size={22} aria-hidden="true" /></button>
      <span aria-live="polite" aria-atomic="true">{activeIndex + 1} / {photos.length}</span>
      <button type="button" onClick={() => move(1)} aria-label="Next photo"><ChevronRight size={22} aria-hidden="true" /></button>
    </div>}
  </div>;
}

type MediaItem = { type: 'photo' | 'video'; url: string; alt?: string };

function getEmbeddedVideoUrl(url: string): string | null {
  try {
    const parsed = new URL(url);
    const host = parsed.hostname.replace(/^www\./, '').toLowerCase();
    if (host === 'youtu.be') {
      const id = parsed.pathname.split('/').filter(Boolean)[0];
      return id ? `https://www.youtube.com/embed/${id}?autoplay=1&mute=1&playsinline=1&loop=1&playlist=${id}` : null;
    }
    if (host === 'youtube.com' || host === 'm.youtube.com') {
      const id = parsed.searchParams.get('v') || parsed.pathname.match(/\/(?:embed|shorts)\/([^/?]+)/)?.[1];
      return id ? `https://www.youtube.com/embed/${id}?autoplay=1&mute=1&playsinline=1&loop=1&playlist=${id}` : null;
    }
    if (host === 'vimeo.com' || host.endsWith('.vimeo.com')) {
      const id = parsed.pathname.split('/').filter(Boolean).pop();
      return id && /^\d+$/.test(id) ? `https://player.vimeo.com/video/${id}?autoplay=1&muted=1&loop=1&background=1` : null;
    }
  } catch {
    return null;
  }
  return null;
}

function MediaCarousel({ title, media }: { title: string; media: MediaItem[] }) {
  const [index, setIndex] = useState(0);
  const [isAutoPlaying, setIsAutoPlaying] = useState(() => !window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  const touchStart = useRef<{ x: number; y: number } | null>(null);
  const autoPlayTimerRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const activeIndex = Math.min(index, media.length - 1);
  const move = (offset: number) => {
    setIndex((current) => (Math.min(current, media.length - 1) + offset + media.length) % media.length);
    setIsAutoPlaying(false);
    if (autoPlayTimerRef.current) clearTimeout(autoPlayTimerRef.current);
  };

  useEffect(() => {
    if (!isAutoPlaying || media.length < 2) return;
    autoPlayTimerRef.current = setTimeout(() => {
      setIndex((current) => (current + 1) % media.length);
    }, 6000);
    return () => {
      if (autoPlayTimerRef.current) clearTimeout(autoPlayTimerRef.current);
    };
  }, [index, isAutoPlaying, media.length]);

  const handleMouseEnter = () => setIsAutoPlaying(false);
  const handleMouseLeave = () => setIsAutoPlaying(!window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  return <div
    className="media-carousel"
    role="region"
    aria-roledescription="carousel"
    aria-label={`${title} media`}
    tabIndex={0}
    onMouseEnter={handleMouseEnter}
    onMouseLeave={handleMouseLeave}
    onKeyDown={(event) => {
      if (media.length < 2) return;
      if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
        event.preventDefault();
        move(event.key === 'ArrowLeft' ? -1 : 1);
      }
    }}
  >
    <div
      className="media-carousel-viewport"
      onTouchStart={(event) => {
        const touch = event.touches[0];
        touchStart.current = { x: touch.clientX, y: touch.clientY };
      }}
      onTouchEnd={(event) => {
        const start = touchStart.current;
        touchStart.current = null;
        if (!start || media.length < 2) return;
        const touch = event.changedTouches[0];
        const deltaX = touch.clientX - start.x;
        const deltaY = touch.clientY - start.y;
        if (Math.abs(deltaX) > 40 && Math.abs(deltaX) > Math.abs(deltaY)) move(deltaX < 0 ? 1 : -1);
      }}
      onTouchCancel={() => { touchStart.current = null; }}
    >
      <div className="media-carousel-track" style={{ transform: `translateX(-${activeIndex * 100}%)` }}>
        {media.map((item, itemIndex) => <div
          className="media-carousel-slide"
          key={`${item.url}-${itemIndex}`}
          role="group"
          aria-roledescription="slide"
          aria-label={`${itemIndex + 1} of ${media.length}`}
          aria-hidden={itemIndex !== activeIndex}
        >
          {item.type === 'photo'
            ? <img src={item.url} alt={item.alt || `${title} photo ${itemIndex + 1}`} loading={itemIndex === 0 ? 'eager' : 'lazy'} draggable={false} />
            : getEmbeddedVideoUrl(item.url)
              ? <iframe
                  src={getEmbeddedVideoUrl(item.url) ?? undefined}
                  title={item.alt || `${title} video ${itemIndex + 1}`}
                  allow="autoplay; encrypted-media; picture-in-picture"
                  allowFullScreen
                />
              : <video key={item.url} autoPlay muted loop playsInline preload="metadata" draggable={false}>
                  <source src={item.url} />
                </video>}
        </div>)}
      </div>
    </div>
    {media.length > 1 && <div className="media-carousel-controls">
      <button type="button" onClick={() => move(-1)} aria-label="Previous media"><ChevronLeft size={22} aria-hidden="true" /></button>
      <div className="carousel-dots" role="tablist" aria-label="Media carousel indicators">
        {media.map((_, i) => (
          <button
            key={i}
            role="tab"
            aria-selected={i === activeIndex}
            aria-label={`Show media ${i + 1}`}
            className={`carousel-dot ${i === activeIndex ? 'is-active' : ''}`}
            onClick={() => {
              setIndex(i);
              setIsAutoPlaying(false);
              if (autoPlayTimerRef.current) clearTimeout(autoPlayTimerRef.current);
            }}
          />
        ))}
      </div>
      <button type="button" onClick={() => move(1)} aria-label="Next media"><ChevronRight size={22} aria-hidden="true" /></button>
    </div>}
  </div>;
}

function cleanText(html: string): string {
  const element = document.createElement('div');
  element.innerHTML = html;
  return element.textContent?.trim() ?? '';
}

function normalizeCopy(text: string): string {
  return text.replace(/\s+/g, ' ').trim().toLocaleLowerCase();
}

function removeRepeatedParagraphs(html: string, repeatedCopy: string[]): string {
  if (!html || repeatedCopy.length === 0) return html;
  const repeated = new Set(repeatedCopy.map(normalizeCopy).filter(Boolean));
  const content = document.createElement('div');
  content.innerHTML = html;
  content.querySelectorAll('p').forEach((paragraph) => {
    if (repeated.has(normalizeCopy(paragraph.textContent ?? ''))) paragraph.remove();
  });
  return content.innerHTML;
}

function pageUrl(slug: string): string {
  return api?.pageUrls[slug] ?? (slug === 'home' ? '/' : `/${slug}/`);
}

function siteCopy(key: string, fallback: string): string {
  return api?.siteCopy?.[key]?.trim() || fallback;
}

function readMetaText(meta: Record<string, string | string[]> | undefined, key: string): string {
  const value = meta?.[key];
  return typeof value === 'string' ? value.trim() : '';
}

function readMetaNumber(meta: Record<string, string | string[]> | undefined, key: string): number | undefined {
  const value = readMetaText(meta, key);
  if (value === '') return undefined;
  const number = Number(value);
  return Number.isFinite(number) ? number : undefined;
}

function currentSlug(): string {
  if (api?.pageSlug) return api.pageSlug;
  const slug = window.location.pathname.split('/').filter(Boolean).at(-1);
  return slug ?? 'home';
}

async function getJson<T>(path: string): Promise<T> {
  if (!api?.restUrl) throw new Error('WordPress REST API is not configured.');
  const response = await fetch(`${api.restUrl}${path}`, { cache: 'no-store', headers: { Accept: 'application/json' } });
  if (!response.ok) throw new Error(`WordPress returned ${response.status}.`);
  return response.json() as Promise<T>;
}

function isMobileNavigation(): boolean {
  return window.matchMedia('(max-width: 850px)').matches;
}

function PageScrollbar() {
  const [metrics, setMetrics] = useState({ top: 0, height: 0, maxScroll: 0, position: 0 });
  const [visible, setVisible] = useState(false);
  const [dragging, setDragging] = useState(false);
  const dragOffset = useRef(0);

  useEffect(() => {
    const root = document.documentElement;
    let hideTimer: number | undefined;
    const updateMetrics = () => {
      const viewport = window.innerHeight;
      const contentHeight = root.scrollHeight;
      const maxScroll = Math.max(0, contentHeight - viewport);
      const height = maxScroll ? Math.min(viewport, Math.max(40, viewport * viewport / contentHeight)) : 0;
      const position = Math.min(maxScroll, Math.max(0, window.scrollY));
      setMetrics({ height, maxScroll, position, top: maxScroll ? (viewport - height) * position / maxScroll : 0 });
    };
    const onScroll = () => {
      updateMetrics();
      setVisible(true);
      window.clearTimeout(hideTimer);
      hideTimer = window.setTimeout(() => setVisible(false), 1200);
    };
    const observer = new ResizeObserver(updateMetrics);
    root.classList.add('has-auto-scrollbar');
    observer.observe(document.body);
    updateMetrics();
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', updateMetrics);
    return () => {
      observer.disconnect();
      window.removeEventListener('scroll', onScroll);
      window.removeEventListener('resize', updateMetrics);
      window.clearTimeout(hideTimer);
      root.classList.remove('has-auto-scrollbar');
    };
  }, []);

  const scrollToPointer = (clientY: number) => {
    const travel = window.innerHeight - metrics.height;
    if (travel > 0) window.scrollTo({ top: Math.max(0, Math.min(travel, clientY - dragOffset.current)) * metrics.maxScroll / travel, behavior: 'instant' });
  };

  return <div
    className={`page-scrollbar${visible || dragging ? ' is-visible' : ''}`}
    hidden={!metrics.maxScroll}
    role="scrollbar"
    aria-label="Page scroll position"
    aria-controls="vanregen-root"
    aria-orientation="vertical"
    aria-valuemin={0}
    aria-valuemax={100}
    aria-valuenow={metrics.maxScroll ? Math.round(metrics.position / metrics.maxScroll * 100) : 0}
    tabIndex={0}
    style={{ height: metrics.height, transform: `translateY(${metrics.top}px)` }}
    onPointerDown={(event) => {
      event.preventDefault();
      dragOffset.current = event.clientY - metrics.top;
      event.currentTarget.setPointerCapture(event.pointerId);
      setDragging(true);
    }}
    onPointerMove={(event) => { if (event.currentTarget.hasPointerCapture(event.pointerId)) scrollToPointer(event.clientY); }}
    onPointerUp={(event) => {
      if (event.currentTarget.hasPointerCapture(event.pointerId)) event.currentTarget.releasePointerCapture(event.pointerId);
      setDragging(false);
    }}
    onPointerCancel={() => setDragging(false)}
    onLostPointerCapture={() => setDragging(false)}
    onKeyDown={(event) => {
      const steps: Record<string, number> = { ArrowDown: 40, ArrowUp: -40, PageDown: window.innerHeight, PageUp: -window.innerHeight };
      if (event.key === 'Home' || event.key === 'End') {
        event.preventDefault();
        window.scrollTo({ top: event.key === 'Home' ? 0 : metrics.maxScroll, behavior: 'instant' });
      } else if (event.key in steps) {
        event.preventDefault();
        window.scrollBy({ top: steps[event.key], behavior: 'instant' });
      }
    }}
  />;
}

function configureVideoPlayback(root: ParentNode) {
  root.querySelectorAll('video').forEach((video) => {
    video.autoplay = true;
    video.defaultMuted = true;
    video.muted = true;
    video.loop = true;
    video.playsInline = true;
    video.setAttribute('autoplay', '');
    video.setAttribute('muted', '');
    video.setAttribute('loop', '');
    video.setAttribute('playsinline', '');
    if (video.dataset.vanregenLoopConfigured) return;
    video.dataset.vanregenLoopConfigured = 'true';
    const play = () => {
      void video.play().catch((error: unknown) => {
        console.warn('A muted video could not autoplay.', error);
      });
    };
    video.addEventListener('loadeddata', play);
    play();
  });

  root.querySelectorAll('iframe').forEach((iframe) => {
    try {
      const source = iframe.src ? new URL(iframe.src) : null;
      if (!source || iframe.dataset.vanregenLoopConfigured) return;
      const host = source.hostname.replace(/^www\./, '').toLowerCase();
      if (host === 'youtube.com' || host === 'youtube-nocookie.com' || host === 'youtu.be') {
        const id = source.searchParams.get('v') || source.pathname.match(/\/(?:embed|shorts)\/([^/?]+)/)?.[1];
        source.searchParams.set('autoplay', '1');
        source.searchParams.set('mute', '1');
        source.searchParams.set('playsinline', '1');
        source.searchParams.set('loop', '1');
        if (id) source.searchParams.set('playlist', id);
      } else if (host === 'player.vimeo.com' || host === 'vimeo.com') {
        source.searchParams.set('autoplay', '1');
        source.searchParams.set('muted', '1');
        source.searchParams.set('loop', '1');
        source.searchParams.set('background', '1');
      } else {
        return;
      }
      iframe.dataset.vanregenLoopConfigured = 'true';
      iframe.src = source.toString();
      const permissions = new Set(iframe.allow.split(';').map((permission) => permission.trim()).filter(Boolean));
      permissions.add('autoplay');
      iframe.allow = [...permissions].join('; ');
    } catch (error) {
      console.warn('A video embed URL could not be configured for looping playback.', error);
    }
  });
}

function App() {
  const slug = currentSlug();
  const isHome = api?.isHome ?? (slug === 'home' || slug === '');
  const isServicePost = api?.postType === 'services';
  const isProjectPost = api?.postType === 'projects';
  const isPost = api?.postType === 'post';
  const isServiceDetail = isServicePost || Boolean(servicePageSlugs[slug]);
  const [menuOpen, setMenuOpen] = useState(false);
  const [servicesMenuOpen, setServicesMenuOpen] = useState(false);
  const menuRef = useRef<HTMLDivElement>(null);
  const menuHomeRef = useRef<HTMLAnchorElement>(null);
  const suppressMenuFocus = useRef(false);
  const [prefersReducedMotion, setPrefersReducedMotion] = useState(() => window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  const [page, setPage] = useState<WordPressPage | null>(null);
  const [servicePage, setServicePage] = useState<WordPressItem | null>(null);
  const [project, setProject] = useState<WordPressItem | null>(null);
  const [blogPost, setBlogPost] = useState<WordPressItem | null>(null);
  const [heroMediaLoaded, setHeroMediaLoaded] = useState(false);
  const [services, setServices] = useState<WordPressItem[]>([]);
  const [networkLogos, setNetworkLogos] = useState<NetworkLogoItem[]>([]);
  const [projects, setProjects] = useState<WordPressItem[]>([]);
  const [activeGallery, setActiveGallery] = useState<{ title: string; photos: string[] } | null>(null);
  const [impactMetrics, setImpactMetrics] = useState<ImpactMetric[]>(DEFAULT_IMPACT_METRICS);
  const [activeImpactMetric, setActiveImpactMetric] = useState<string | null>(null);
  const galleryCloseRef = useRef<HTMLButtonElement>(null);
  const [contentError, setContentError] = useState('');
  const [wasteKg, setWasteKg] = useState(15000);
  const [wasteModel, setWasteModel] = useState<'mixed' | 'it' | 'mobile'>('mixed');
  const [recoveryScenario, setRecoveryScenario] = useState<'conservative' | 'base' | 'optimistic'>('base');
  const [formState, setFormState] = useState<'idle' | 'sending' | 'sent' | 'error'>('idle');
  const [formError, setFormError] = useState('');
  const [formSuccessMessage, setFormSuccessMessage] = useState('Your inquiry was received.');
  const [inquiry, setInquiry] = useState<Inquiry>(() => ({
    name: '',
    company: '',
    email: '',
    phone: '',
    services: [{ service: '', products: [{ product: '', quantity: '1' }] }],
    message: '',
    consent: false,
    website: '',
    ...readInquiryPrefill(),
  }));

  useEffect(() => {
    if (!menuOpen) return;
    const closeOnEscape = (event: KeyboardEvent) => {
      if (event.key !== 'Escape' || isMobileNavigation()) return;
      setMenuOpen(false);
      setServicesMenuOpen(false);
      suppressMenuFocus.current = true;
      menuHomeRef.current?.focus();
      suppressMenuFocus.current = false;
    };
    const closeOnOutsideClick = (event: PointerEvent) => {
      if (!isMobileNavigation() && event.target instanceof Node && !menuRef.current?.contains(event.target)) {
        setMenuOpen(false);
        setServicesMenuOpen(false);
      }
    };
    window.addEventListener('keydown', closeOnEscape);
    document.addEventListener('pointerdown', closeOnOutsideClick);
    return () => {
      window.removeEventListener('keydown', closeOnEscape);
      document.removeEventListener('pointerdown', closeOnOutsideClick);
    };
  }, [menuOpen]);

  useEffect(() => {
    if (!['contact', 'contact-quote'].includes(slug) || !new URLSearchParams(window.location.search).has('message')) return;
    const textarea = document.getElementById('inquiry-message');
    const focusTimer = window.setTimeout(() => {
      textarea?.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'center' });
      textarea?.focus();
    }, 100);
    return () => window.clearTimeout(focusTimer);
  }, [prefersReducedMotion, slug]);

  useEffect(() => {
    setMenuOpen(false);
    setServicesMenuOpen(false);
    if (window.location.hash) window.history.replaceState(null, '', `${window.location.pathname}${window.location.search}`);
    const previousScrollRestoration = window.history.scrollRestoration;
    window.history.scrollRestoration = 'manual';
    const resetTop = () => window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
    resetTop();
    const frame = window.requestAnimationFrame(resetTop);
    const timer = window.setTimeout(resetTop, 120);
    const delayedTimer = window.setTimeout(resetTop, 500);
    const resetOnPageshow = () => resetTop();
    window.addEventListener('pageshow', resetOnPageshow);
    return () => {
      window.history.scrollRestoration = previousScrollRestoration;
      window.cancelAnimationFrame(frame);
      window.clearTimeout(timer);
      window.clearTimeout(delayedTimer);
      window.removeEventListener('pageshow', resetOnPageshow);
    };
  }, [slug]);

  useEffect(() => {
    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    const updateMotionPreference = () => setPrefersReducedMotion(motionPreference.matches);
    updateMotionPreference();
    motionPreference.addEventListener('change', updateMotionPreference);
    return () => motionPreference.removeEventListener('change', updateMotionPreference);
  }, []);

  useEffect(() => {
    const root = document.getElementById('vanregen-root');
    if (!root) return;
    configureVideoPlayback(root);
    const observer = new MutationObserver(() => configureVideoPlayback(root));
    observer.observe(root, { childList: true, subtree: true });
    return () => observer.disconnect();
  }, [slug]);

  useEffect(() => {
    if (!activeGallery) return;
    const previousFocus = document.activeElement instanceof HTMLElement ? document.activeElement : null;
    const closeOnEscape = (event: KeyboardEvent) => {
      if (event.key === 'Escape') setActiveGallery(null);
    };
    document.body.classList.add('gallery-modal-open');
    window.addEventListener('keydown', closeOnEscape);
    galleryCloseRef.current?.focus();
    return () => {
      document.body.classList.remove('gallery-modal-open');
      window.removeEventListener('keydown', closeOnEscape);
      previousFocus?.focus();
    };
  }, [activeGallery]);

  useEffect(() => {
    if (!api?.restUrl) return;
    setContentError('');
    setPage(null);
    setServicePage(null);
    setNetworkLogos([]);
    setProject(null);
    setBlogPost(null);
    setHeroMediaLoaded(false);
    const requests: Promise<void>[] = [];
    if (!isServicePost && !isProjectPost && !isPost) {
      requests.push(
        getJson<WordPressPage[]>(`wp/v2/pages?slug=${encodeURIComponent(isHome ? 'home' : slug)}&status=publish&_fields=id,slug,title,content,excerpt,link,meta`)
          .then((pages) => {
            setPage(pages[0] ?? null);
            if (!isServiceDetail) setHeroMediaLoaded(true);
          })
          .catch(() => setContentError('Page content could not be loaded from WordPress.')),
      );
    }
    if (isPost) {
      requests.push(
        getJson<WordPressItem[]>(`wp/v2/posts?slug=${encodeURIComponent(slug)}&_embed`)
          .then((posts) => {
            setBlogPost(posts[0] ?? null);
            if (!isServiceDetail) setHeroMediaLoaded(true);
          })
          .catch(() => setBlogPost(null)),
      );
    }
    const serviceSlug = servicePageSlugs[slug];
    if (isServicePost || serviceSlug) {
      requests.push(
        getJson<WordPressItem[]>(`wp/v2/services?slug=${encodeURIComponent(serviceSlug ?? slug)}&_embed`)
          .then((items) => {
            setServicePage(items[0] ?? null);
            setHeroMediaLoaded(true);
          })
          .catch(() => setServicePage(null)),
      );
    }
    if (isProjectPost || (!isHome && !knownPageSlugs.has(slug) && !isServicePost && !isPost)) {
      requests.push(
        getJson<WordPressItem[]>(`wp/v2/projects?slug=${encodeURIComponent(slug)}&_embed`)
          .then((items) => {
            setProject(items[0] ?? null);
            if (isProjectPost && !isServiceDetail) setHeroMediaLoaded(true);
          })
          .catch(() => setProject(null)),
      );
    }
    if (isHome || isServicePost || Boolean(servicePageSlugs[slug]) || ['services', 'contact-quote'].includes(slug)) {
      requests.push(
        getJson<WordPressItem[]>('wp/v2/services?per_page=100&_embed&status=publish')
          .then(setServices)
          .catch(() => setServices([])),
      );
    }
    if (isHome || slug === 'projects') {
      requests.push(
        getJson<WordPressItem[]>('wp/v2/projects?per_page=100&_embed&status=publish')
          .then(setProjects)
          .catch(() => setProjects([])),
      );
    }
    if (isServicePost || Boolean(servicePageSlugs[slug]) || slug === 'social-impact') {
      requests.push(
        getJson<NetworkLogoItem[]>('wp/v2/clients-partners?per_page=100&status=publish&_embed&orderby=menu_order&order=asc')
          .then(setNetworkLogos)
          .catch(() => setNetworkLogos([])),
      );
    }
    void Promise.all(requests);
  }, [isHome, isPost, isProjectPost, isServiceDetail, isServicePost, slug]);

  useEffect(() => {
    if (!api?.restUrl || slug !== 'social-impact' || !page?.id) {
      setImpactMetrics(DEFAULT_IMPACT_METRICS);
      setActiveImpactMetric(null);
      return;
    }
    getJson<ImpactMetricsResponse>(`wp/v2/pages/${page.id}?_fields=vanregen_impact_metrics`)
      .then((response) => {
        const metricsSource = response.vanregen_impact_metrics ?? page.meta?.vanregen_impact_metrics;
        if (metricsSource) {
          let metricsArray: unknown[] = [];
          if (Array.isArray(metricsSource)) {
            metricsArray = metricsSource;
          } else if (typeof metricsSource === 'string') {
            try {
              const parsed = JSON.parse(metricsSource);
              metricsArray = Array.isArray(parsed) ? parsed : [];
            } catch {
              metricsArray = [];
            }
          }
          const normalized = metricsArray
            .filter((item: unknown): item is Record<string, unknown> => typeof item === 'object' && item !== null)
            .map((item: Record<string, unknown>) => ({
              label: typeof item.label === 'string' ? item.label : '',
              value: typeof item.value === 'string' ? item.value : '',
              description: typeof item.description === 'string' ? item.description : '',
              icon: typeof item.icon === 'string' ? item.icon : undefined,
            }))
            .filter((item: ImpactMetric) => item.label || item.value);
          if (normalized.length > 0) {
            setImpactMetrics(normalized.map((metric: ImpactMetric, index: number) => ({
              ...DEFAULT_IMPACT_METRICS[index],
              ...metric,
              label: metric.label || DEFAULT_IMPACT_METRICS[index]?.label || `Impact ${index + 1}`,
              value: metric.value || DEFAULT_IMPACT_METRICS[index]?.value || '0',
              description: metric.description || '',
            })));
            setActiveImpactMetric(null);
          } else {
            setImpactMetrics(DEFAULT_IMPACT_METRICS);
          }
        }
      })
      .catch(() => {
        // Keep default values
      });
  }, [page?.id, slug, api?.restUrl]);

  function updateInquiry<K extends keyof Inquiry>(key: K, value: Inquiry[K]) {
    setInquiry((current) => ({ ...current, [key]: value }));
  }

  function selectInquiryService(serviceIndex: number, service: string) {
    setInquiry((current) => ({
      ...current,
      services: current.services.map((selection, index) => (
        index === serviceIndex ? { service, products: [{ product: '', quantity: '1' }] } : selection
      )),
    }));
  }

  function addInquiryService() {
    setInquiry((current) => ({
      ...current,
      services: [...current.services, { service: '', products: [{ product: '', quantity: '1' }] }],
    }));
  }

  function removeInquiryService(serviceIndex: number) {
    setInquiry((current) => ({
      ...current,
      services: current.services.filter((_, index) => index !== serviceIndex),
    }));
  }

  function updateInquiryProduct(serviceIndex: number, productIndex: number, key: keyof InquiryProduct, value: string) {
    setInquiry((current) => ({
      ...current,
      services: current.services.map((selection, index) => index === serviceIndex
        ? {
            ...selection,
            products: selection.products.map((product, index) => (
              index === productIndex ? { ...product, [key]: value } : product
            )),
          }
        : selection),
    }));
  }

  function addInquiryProduct(serviceIndex: number) {
    setInquiry((current) => ({
      ...current,
      services: current.services.map((selection, index) => index === serviceIndex
        ? { ...selection, products: [...selection.products, { product: '', quantity: '1' }] }
        : selection),
    }));
  }

  function removeInquiryProduct(serviceIndex: number, productIndex: number) {
    setInquiry((current) => ({
      ...current,
      services: current.services.map((selection, index) => index === serviceIndex
        ? { ...selection, products: selection.products.filter((_, index) => index !== productIndex) }
        : selection),
    }));
  }

  async function submitInquiry(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    setFormState('sending');
    setFormError('');
    try {
      const contextService = inquiry.services.find((selection) => selection.service)?.service;
      const requestPayload = slug === 'contact-quote'
        ? { ...inquiry, request_type: 'quote' }
        : {
            name: inquiry.name,
            company: inquiry.company,
            email: inquiry.email,
            phone: inquiry.phone,
            message: inquiry.message,
            consent: inquiry.consent,
            website: inquiry.website,
            request_type: 'contact',
            ...(contextService ? { context_service: contextService } : {}),
          };
      const response = await fetch(`${api?.restUrl ?? '/wp-json/'}vanregen/v1/inquiries`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          ...(api?.restNonce ? { 'X-WP-Nonce': api.restNonce } : {}),
        },
        body: JSON.stringify(requestPayload),
      });
      const result = await response.json() as { message?: string };
      if (!response.ok) throw new Error(result.message ?? 'Your request could not be sent. Please try again.');
      setFormSuccessMessage(result.message ?? 'Your inquiry was received.');
      setFormState('sent');
      setInquiry({ name: '', company: '', email: '', phone: '', services: [{ service: '', products: [{ product: '', quantity: '1' }] }], message: '', consent: false, website: '' });
    } catch (error) {
      setFormError(error instanceof Error ? error.message : 'Something went wrong. Please try again.');
      setFormState('error');
    }
  }

  const title = slug === 'contact-quote'
    ? cleanText(page?.title.rendered ?? '') || 'Request a Quote'
    : servicePage ? cleanText(servicePage.title.rendered) : page ? cleanText(page.title.rendered) : project ? cleanText(project.title.rendered) : blogPost ? cleanText(blogPost.title.rendered) : pageLabels[slug] ?? 'Van Regen';
  const content = servicePage?.content.rendered ?? page?.content.rendered ?? project?.content.rendered ?? blogPost?.content.rendered ?? '';
  const detailMedia = servicePage?._embedded?.['wp:featuredmedia']?.[0] ?? project?._embedded?.['wp:featuredmedia']?.[0] ?? blogPost?._embedded?.['wp:featuredmedia']?.[0];
  const pageCopy = (key: string, fallback: string) => readMetaText(page?.meta, `vanregen_${key}`) || fallback;
  const socialImpactEyebrow = pageCopy('social_impact_eyebrow', 'SOCIAL IMPACT INITIATIVE');
  const socialImpactHeroHeading = pageCopy('social_impact_hero_heading', 'Empowering Children Through Technology.');
  const socialImpactHeroSummary = pageCopy('social_impact_hero_summary', 'Giving underprivileged children access to digital education, technology and opportunities for a brighter tomorrow.');
  const socialImpactExploreLabel = pageCopy('social_impact_explore_label', 'Explore Our Initiatives');
  const socialImpactPartnerLabel = pageCopy('social_impact_partner_label', 'Become a Partner');
  const sustainabilityProcessedKg = readMetaNumber(page?.meta, 'vanregen_sustainability_processed_kg');
  const modelPrefix = wasteModel === 'mixed' ? '' : `${wasteModel}_`;
  const mixedMetalRecoveryRate = readMetaNumber(page?.meta, 'vanregen_sustainability_metal_recovery_percent');
  const mixedCo2eAvoidedPerKg = readMetaNumber(page?.meta, 'vanregen_sustainability_co2e_avoided_per_kg');
  const selectedMetalRecoveryRate = readMetaNumber(page?.meta, `vanregen_sustainability_${modelPrefix}metal_recovery_percent`);
  const selectedCo2eAvoidedPerKg = readMetaNumber(page?.meta, `vanregen_sustainability_${modelPrefix}co2e_avoided_per_kg`);
  const metalRecoveryRate = selectedMetalRecoveryRate ?? mixedMetalRecoveryRate;
  const co2eAvoidedPerKg = selectedCo2eAvoidedPerKg ?? mixedCo2eAvoidedPerKg;
  const usesMixedFallback = wasteModel !== 'mixed' && (selectedMetalRecoveryRate === undefined || selectedCo2eAvoidedPerKg === undefined);
  const scenarioMultiplier = readMetaNumber(page?.meta, `vanregen_sustainability_scenario_${recoveryScenario}_multiplier`) ?? 1;
  const energyRecoveredPerKg = readMetaNumber(page?.meta, 'vanregen_sustainability_energy_recovered_kwh_per_kg');
  const landfillDivertedPercent = readMetaNumber(page?.meta, 'vanregen_sustainability_landfill_diverted_percent');
  const waterSavedPerKg = readMetaNumber(page?.meta, 'vanregen_sustainability_water_saved_l_per_kg');
  const estimatedMetalsKg = metalRecoveryRate === undefined ? undefined : wasteKg * metalRecoveryRate / 100 * scenarioMultiplier;
  const estimatedCo2eKg = co2eAvoidedPerKg === undefined ? undefined : wasteKg * co2eAvoidedPerKg * scenarioMultiplier;
  const estimatedEnergyKwh = energyRecoveredPerKg === undefined ? undefined : wasteKg * energyRecoveredPerKg * scenarioMultiplier;
  const estimatedLandfillKg = landfillDivertedPercent === undefined ? undefined : wasteKg * landfillDivertedPercent / 100 * scenarioMultiplier;
  const estimatedWaterLitres = waterSavedPerKg === undefined ? undefined : wasteKg * waterSavedPerKg * scenarioMultiplier;
  const formatModelEstimate = (value: number | undefined, unit: string) => value === undefined ? 'Not configured' : `${Math.round(value).toLocaleString()} ${unit}`;
  const sustainabilityModelNote = `${usesMixedFallback ? 'Category-specific rates are incomplete; mixed-electronics rates are used where blank. ' : ''}Factors: metals ${metalRecoveryRate ?? 'not configured'}%; CO2e ${co2eAvoidedPerKg ?? 'not configured'} kg/kg; energy ${energyRecoveredPerKg ?? 'not configured'} kWh/kg; landfill ${landfillDivertedPercent ?? 'not configured'}%; water ${waterSavedPerKg ?? 'not configured'} L/kg; scenario ${scenarioMultiplier}x.`;
  const heroRecord = isServiceDetail ? servicePage : isProjectPost ? project : isPost ? blogPost : page;
  const heroMediaMeta = heroMediaLoaded ? heroRecord?.meta : api?.heroMedia;
  const heroVideoUrl = readMetaText(heroMediaMeta, 'vanregen_page_hero_video_url');
  const heroImageUrl = readMetaText(heroMediaMeta, 'vanregen_page_hero_image_url');
  const heroVideoCredit = readMetaText(heroMediaMeta, 'vanregen_page_hero_video_credit');
  const socialImpactHeroGallery: MediaItem[] = (() => {
    if (slug !== 'social-impact' || !page?.meta) return [];
    const gallery = page.meta.vanregen_hero_gallery;
    if (!Array.isArray(gallery)) return [];
    const items: MediaItem[] = [];
    gallery.forEach((item) => {
      if (typeof item === 'object' && item !== null) {
        const obj = item as Record<string, unknown>;
        if ((obj.type === 'photo' || obj.type === 'video') && typeof obj.url === 'string') {
          items.push({ type: obj.type as 'photo' | 'video', url: obj.url, alt: typeof obj.alt === 'string' ? obj.alt : undefined });
        }
      }
    });
    return items;
  })();
  const contactEmails = pageCopy('contact_emails', 'info@vanregen.in\nranjit@vanregen.in').split(/\r?\n/).map((email) => email.trim()).filter(Boolean);
  const contactPhones = pageCopy('contact_phones', '+91 96655 55591\n+91 94231 37475').split(/\r?\n/).map((phone) => phone.trim()).filter(Boolean);
  const contactFormHeading = pageCopy(
    'contact_heading',
    slug === 'contact-quote' ? 'Tell us which services and products you need.' : 'Tell us what you are working through.',
  );
  const contactFormDescription = pageCopy(
    'contact_description',
    slug === 'contact-quote'
      ? 'Choose the services, products and quantities for your quote, then share your contact details.'
      : 'Share a few details and the team can follow up about your request.',
  );
  const summaryCopy = readMetaText(page?.meta, 'vanregen_page_summary') || cleanText(servicePage?.excerpt.rendered ?? page?.excerpt.rendered ?? project?.excerpt.rendered ?? blogPost?.excerpt.rendered ?? '');
  const normalizedBody = normalizeCopy(cleanText(content));
  const pageSummary = slug === 'contact-quote'
    ? summaryCopy || 'Choose one or more services, products, and quantities, then share your contact details.'
    : summaryCopy && normalizedBody.includes(normalizeCopy(summaryCopy))
      ? ''
      : summaryCopy || 'Thoughtful resource recovery and industrial services, shaped around your materials and your operation.';
  const serviceHeroTitle = (servicePage?.slug ?? slug) === 'e-waste-recycling'
    ? 'Responsible E-Waste Recycling Solutions'
    : (servicePage?.slug ?? slug) === 'rare-earth-minerals'
      ? 'Recovering Tomorrow’s Resources from Today’s E-Waste'
    : (servicePage?.slug ?? slug) === 'epr-documentation'
      ? 'Extended Producer Responsibility (EPR) Documentation'
      : (servicePage?.slug ?? slug) === 'itad-asset-buyback'
        ? 'IT Asset Disposition (ITAD) & Buyback Solutions'
        : (servicePage?.slug ?? slug) === 'data-destruction'
          ? 'Secure Data Destruction & IT Asset Sanitisation'
          : title;
  const serviceHeroSummary = (servicePage?.slug ?? slug) === 'e-waste-recycling'
    ? 'Give obsolete electronics a second life through secure, responsible and environmentally conscious collection, dismantling, material recovery and disposal.'
    : (servicePage?.slug ?? slug) === 'rare-earth-minerals'
      ? 'Discover how valuable rare earth elements inside discarded electronics can be identified and channelised through responsible, authorised recovery pathways.'
    : (servicePage?.slug ?? slug) === 'epr-documentation'
      ? 'Simplifying EPR compliance. Strengthening environmental responsibility through organized documentation, accurate records and transparent waste-management support.'
      : (servicePage?.slug ?? slug) === 'itad-asset-buyback'
        ? 'Maximize Asset Value. Minimize Environmental Impact. Secure collection, evaluation, data sanitization, refurbishment, resale and responsible recycling for retiring IT infrastructure.'
        : (servicePage?.slug ?? slug) === 'data-destruction'
          ? 'Your Data. Your Security. Our Responsibility. Structured sanitization and destruction solutions for storage devices and enterprise IT equipment.'
          : pageSummary;
  const renderedPageContent = isHome
    ? removeRepeatedParagraphs(content, [pageCopy('home_intro_body', ''), summaryCopy])
    : content;
  const legacyServicesCopy = [
    'Every engagement follows an accountable workflow from enterprise intake through documented closure.',
    'Additional services described',
    'The source profile also mentions',
  ];
  const pageBodyContent = slug === 'services' && legacyServicesCopy.some((marker) => content.includes(marker))
    ? ''
    : content;
  const serviceItems: ServiceDirectoryItem[] = services.length
    ? services.map((item) => ({
        title: cleanText(item.title.rendered),
        excerpt: cleanText(item.excerpt.rendered || item.content.rendered),
        icon: serviceIcons[item.slug] ?? Cpu,
        image: item._embedded?.['wp:featuredmedia']?.[0]?.source_url ?? '',
        slug: item.slug,
        link: item.link,
        products: Array.isArray(item.meta?.vanregen_service_products)
          ? item.meta.vanregen_service_products.filter((product): product is string => typeof product === 'string')
          : [],
      })).sort((a, b) => {
        const aIndex = serviceQuoteOrder.indexOf(a.slug);
        const bIndex = serviceQuoteOrder.indexOf(b.slug);
        return (aIndex === -1 ? serviceQuoteOrder.length : aIndex) - (bIndex === -1 ? serviceQuoteOrder.length : bIndex);
      })
    : api?.restUrl ? [] : serviceFallbacks;
  const visibleClientLogos = servicePage
    && readMetaText(servicePage.meta, 'vanregen_show_client_carousel') !== '0'
    ? networkLogos.filter((item) => {
        const type = item.meta?.vanregen_network_type;
        const serviceIds = Array.isArray(item.meta?.vanregen_network_service_ids)
          ? item.meta.vanregen_network_service_ids.map(Number)
          : [];
        return (type === 'client' || type === 'both') && serviceIds.includes(servicePage.id);
      })
    : [];
  const visiblePartnerLogos = networkLogos.filter((item) => (
    item.meta?.vanregen_network_type === 'partner' || item.meta?.vanregen_network_type === 'both'
  ));
  const showPartnerCarousel = slug !== 'social-impact'
    || readMetaText(page?.meta, 'vanregen_show_partner_carousel') !== '0';
  const canAddInquiryService = serviceItems.length > inquiry.services.length
    && inquiry.services.every((selection) => Boolean(selection.service));
  const serviceDetailImage = servicePage ? serviceItems.find((service) => service.slug === servicePage.slug)?.image : undefined;
  const detailImageUrl = detailMedia?.source_url ?? serviceDetailImage;
  const projectPhotos = project && Array.isArray(project.meta?.vanregen_project_gallery)
    ? project.meta.vanregen_project_gallery.filter((url): url is string => typeof url === 'string')
    : [];
  const pageGalleryPhotos = page && Array.isArray(page.meta?.vanregen_projects_gallery)
    ? page.meta.vanregen_projects_gallery.filter((url): url is string => typeof url === 'string')
    : [];
  const projectGalleryGroups = projects.map((item) => ({
    project: item,
    photos: Array.isArray(item.meta?.vanregen_project_gallery)
      ? [...new Set(item.meta.vanregen_project_gallery.filter((url): url is string => typeof url === 'string'))]
      : [],
  })).filter((group) => group.photos.length > 0);
    const hasProjectGalleryPhotos = projectGalleryGroups.length > 0 || pageGalleryPhotos.length > 0;
    const heroMediaPoster = heroImageUrl || detailMedia?.source_url || (isServiceDetail ? detailImageUrl : undefined) || (isHome || slug === 'services' ? serviceItems[0]?.image : undefined);
    const shouldPlayHeroVideo = Boolean(heroVideoUrl) && !prefersReducedMotion;
    const usesMediaHero = slug !== 'social-impact' && (isServiceDetail || slug === 'services' || Boolean(heroImageUrl || heroVideoUrl || detailMedia?.source_url));
  const headerOverMedia = isHome || usesMediaHero || (slug === 'social-impact' && socialImpactHeroGallery.length > 0);
  const navigationItems: NavigationItem[] = api?.navigation?.length
    ? api.navigation
    : [
        { id: 'services', title: 'Services', url: pageUrl('services') },
        { id: 'about', title: 'About', url: pageUrl('about') },
        { id: 'projects', title: 'Projects', url: pageUrl('projects') },
        { id: 'sustainability', title: 'Sustainability', url: pageUrl('sustainability') },
        { id: 'social-impact', title: 'Social Impact', url: pageUrl('social-impact') },
        { id: 'contact', title: 'Contact', url: pageUrl('contact') },
      ];
  const homeLink = document.createElement('a');
  homeLink.href = pageUrl('home');
  const isHomeNavigation = (item: NavigationItem) => {
    if (cleanText(item.title).toLowerCase() === 'home') return true;
    const link = document.createElement('a');
    link.href = item.url;
    return link.origin === homeLink.origin
      && link.pathname.replace(/\/+$/, '') === homeLink.pathname.replace(/\/+$/, '')
      && link.search === homeLink.search
      && link.hash === homeLink.hash;
  };
  const headerNavigationItems = navigationItems.filter((item) => !cleanText(item.title).toLowerCase().includes('contact') && !isHomeNavigation(item));
  return (
    <div className="site-shell">
      <PageScrollbar />
      <div className="topline">
        <span>{siteCopy('companyName', 'VAN REGEN PRIVATE LIMITED')}</span>
        <span className="topline-right">
          <span>{siteCopy('toplineDescriptor', 'RESOURCE RECOVERY / INDUSTRIAL SERVICES')}</span>
          <a className="topline-quote" href={pageUrl('contact-quote')}>Ask a Quote <ArrowUpRight size={13} /></a>
        </span>
      </div>
      <header className={`site-header${headerOverMedia ? ' site-header-over-media' : ''}`}>
        <div ref={menuRef} className="menu-container" onPointerEnter={(event) => { if (event.pointerType === 'mouse' && !isMobileNavigation()) setMenuOpen(true); }} onPointerLeave={(event) => { if (event.pointerType === 'mouse' && !isMobileNavigation()) { setMenuOpen(false); setServicesMenuOpen(false); } }} onBlur={(event) => { if (!isMobileNavigation() && !event.currentTarget.contains(event.relatedTarget)) { setMenuOpen(false); setServicesMenuOpen(false); } }}>
          <a ref={menuHomeRef} className="menu-logo-home" href={pageUrl('home')} aria-label="Go to home page" onFocus={() => { if (!suppressMenuFocus.current) setMenuOpen(true); }}>
            <span className="nav-menu-icon" aria-hidden="true"><img className="brand-logo" src={api?.logoUrl || defaultLogo} alt="" width={768} height={768} decoding="async" /></span>
          </a>
          <button className="menu-toggle" type="button" aria-label={menuOpen ? 'Close menu' : 'Open menu'} aria-expanded={menuOpen} aria-controls="main-navigation" onClick={() => { setMenuOpen(!menuOpen); setServicesMenuOpen(false); }}>
            <span className="nav-menu-icon" aria-hidden="true"><img className="brand-logo" src={api?.logoUrl || defaultLogo} alt="" width={768} height={768} decoding="async" /></span>
          </button>
          <nav id="main-navigation" className={`main-nav${menuOpen ? ' is-open' : ''}`} aria-label="Main navigation">
            <a className="mobile-home-link" href={pageUrl('home')} aria-current={isHome ? 'page' : undefined} onClick={() => { if (isMobileNavigation()) { setMenuOpen(false); setServicesMenuOpen(false); } }}>Home</a>
            {headerNavigationItems.map((item) => {
              const children = (item.children ?? []).filter((child) => !isHomeNavigation(child));
              const label = cleanText(item.title);
              const effectiveChildren = children.length > 0
                ? children
                : label.toLowerCase() === 'services'
                  ? [
                      { id: 'rare-earth-minerals', title: 'Rare Earth Minerals', url: pageUrl('rare-earth-minerals') },
                      { id: 'epr-documentation', title: 'Extended Producer Responsibility (EPR) Documentation', url: pageUrl('epr-documentation') },
                      { id: 'itad-asset-buyback', title: 'IT Asset Disposition & Buyback Solutions', url: pageUrl('itad-asset-buyback') },
                      { id: 'data-destruction', title: 'Secure Data Destruction & IT Asset Sanitisation', url: pageUrl('data-destruction') },
                      { id: 'e-waste-recycling', title: 'E-Waste Recycling', url: pageUrl('e-waste-recycling') },
                    ]
                  : [];
              if (label.toLowerCase() === 'services' && effectiveChildren.length > 0) {
                return <div
                  className={`nav-services${servicesMenuOpen ? ' is-open' : ''}${isServiceDetail ? ' is-current' : ''}`}
                  key={item.id}
                  onPointerEnter={(event) => { if (event.pointerType === 'mouse' && !isMobileNavigation()) setServicesMenuOpen(true); }}
                >
                  <button
                    className="services-menu-toggle services-menu-label"
                    type="button"
                    aria-label="Open services menu"
                    aria-expanded={servicesMenuOpen}
                    onClick={(event) => {
                      event.preventDefault();
                      event.stopPropagation();
                      setMenuOpen(true);
                      setServicesMenuOpen((current) => !current);
                    }}
                  >
                    <span>{label}</span>
                    <ChevronDown size={14} />
                  </button>
                  <div className="services-dropdown">{effectiveChildren.map((child) => <a key={child.id} href={child.url} target={child.target || undefined} onClick={() => { setServicesMenuOpen(false); setMenuOpen(false); }}>{cleanText(child.title)} <ArrowUpRight size={13} /></a>)}</div>
                </div>;
              }
              return <a key={item.id} href={item.url} target={item.target || undefined} onClick={() => { setServicesMenuOpen(false); setMenuOpen(false); }}>{label}</a>;
            })}
          </nav>
        </div>
      </header>

      {isHome ? (
        <>
          <main>
            <section className="hero home-hero">
              {(heroMediaPoster || heroVideoUrl) && <div className={`hero-media${heroMediaPoster || heroVideoUrl ? ' has-visual-media' : ''}`} aria-hidden="true" style={heroMediaPoster ? { backgroundImage: `url("${heroMediaPoster}")` } : undefined}>
                {shouldPlayHeroVideo && <video key={heroVideoUrl} className="hero-video" autoPlay muted loop playsInline preload="auto" poster={heroMediaPoster}>
                  <source src={heroVideoUrl} type="video/mp4" />
                </video>}
              </div>}
              <div className="hero-content">
                <p className="eyebrow light"><span /> {pageCopy('home_hero_eyebrow', 'CORPORATE PROFILE / 2026')}</p>
                <h1><span className="home-hero-heading">{pageCopy('home_hero_heading', 'Responsible recycling.')}</span><span>{pageCopy('home_hero_tagline', 'Enterprise confidence.')}</span></h1>
                <p className="hero-copy">{pageCopy('home_hero_summary', 'Secure IT asset disposition, compliant e-waste processing and traceable circular outcomes.')}</p>
                <div className="hero-actions"><a className="button button-lime" href={pageUrl('services')}>{pageCopy('home_primary_link', 'Explore our services')} <ArrowRight size={17} /></a></div>
              </div>
              <a className="hero-side-link" href={pageUrl('sustainability')}>MATERIALS IN CIRCULATION <ArrowUpRight size={13} /></a>
            </section>

            {renderedPageContent && <article className="wordpress-content home-content" dangerouslySetInnerHTML={{ __html: renderedPageContent }} />}

            <section className="impact-band">
              <div className="impact-copy"><p className="eyebrow light"><span /> {pageCopy('home_impact_eyebrow', 'AT A GLANCE')}</p><h2>{pageCopy('home_impact_heading', 'Measured capacity.\nAccountable operations.').split('\n').map((line, index) => <Fragment key={line + index}>{index > 0 && <br />}{line}</Fragment>)}</h2><p>{pageCopy('home_impact_body', 'The corporate profile reports 20,000 MT approved annual e-waste recycling capacity, an 80,000 sq ft Patas facility footprint, and 12+ years of combined leadership and operating experience.')}</p><a className="text-link light-link" href={pageUrl('about-us')}>{pageCopy('home_impact_link', 'About Van Regen')} <ArrowRight size={16} /></a></div>
              <div className="calculator"><div className="calc-head"><span>{pageCopy('home_calculator_label', 'VOLUME ESTIMATOR')}</span><span>{pageCopy('home_calculator_badge', 'ILLUSTRATIVE ONLY')}</span></div><label htmlFor="waste-volume">{pageCopy('home_calculator_volume_label', 'Estimated material volume')} <strong>{wasteKg.toLocaleString()} kg</strong></label><input id="waste-volume" type="range" min="1000" max="100000" step="1000" value={wasteKg} onChange={(event) => setWasteKg(Number(event.target.value))} /><div className="range-labels"><span>1,000 kg</span><span>100,000 kg</span></div><div className="calc-result"><div><Sprout size={19} /><strong>{Math.floor(wasteKg / 1000)}</strong><span>{pageCopy('home_calculator_tree_label', 'illustrative tree equivalents*')}</span></div><p>{pageCopy('home_calculator_notice', '*Based on a hypothetical ratio of one tree per 1,000 kg. No planting or carbon credit is guaranteed by this estimate.')}</p></div></div>
            </section>

          </main>
        </>
      ) : (
        <main className="inner-page">
          {slug === 'projects' ? null : slug === 'social-impact' && socialImpactHeroGallery.length > 0
            ? <section className="hero social-impact-hero"><MediaCarousel title={socialImpactHeroHeading} media={socialImpactHeroGallery} /><div className="hero-content"><p className="eyebrow light"><span /> {socialImpactEyebrow}</p><h1>{socialImpactHeroHeading}</h1><p className="hero-copy">{socialImpactHeroSummary}</p><div className="hero-actions"><button type="button" className="button button-lime" onClick={() => document.getElementById('social-impact-metrics')?.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'start' })}>{socialImpactExploreLabel}</button><button type="button" className="button button-ghost" onClick={() => document.getElementById('impact-partnership')?.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth', block: 'start' })}>{socialImpactPartnerLabel}</button></div></div></section>
            : usesMediaHero
            ? <section className={`hero service-hero${slug === 'services' ? ' service-directory-hero' : ''}${isServiceDetail ? ' service-detail-hero' : ''}${slug === 'rare-earth-minerals' ? ' rare-earth-hero' : ''}`}>
                {isServiceDetail
                  ? <div className={`hero-media${heroMediaPoster || heroVideoUrl ? ' has-visual-media' : ''}`} aria-hidden="true" style={heroMediaPoster ? { backgroundImage: `url("${heroMediaPoster}")` } : undefined}>
                      {shouldPlayHeroVideo && <video key={heroVideoUrl} className="hero-video" autoPlay muted loop playsInline preload="auto" poster={heroMediaPoster}>
                        <source src={heroVideoUrl} type="video/mp4" />
                      </video>}
                    </div>
                  : <div className={`hero-media${heroMediaPoster || heroVideoUrl ? ' has-visual-media' : ''}`} aria-hidden="true" style={heroMediaPoster ? { backgroundImage: `url("${heroMediaPoster}")` } : undefined}>
                      {shouldPlayHeroVideo && <video key={heroVideoUrl} className="hero-video" autoPlay muted loop playsInline preload="auto" poster={heroMediaPoster}>
                        <source src={heroVideoUrl} type="video/mp4" />
                      </video>}
                    </div>}
                <div className="hero-content">
                  <p className="eyebrow light"><span /> {isServiceDetail ? `SERVICES / ${serviceHeroTitle}` : slug === 'services' ? 'OUR SERVICES' : `${siteCopy('brandName', 'VAN REGEN')} / ${title}`}</p>
                  <h1>{serviceHeroTitle}</h1>
                  <p className="hero-copy">{serviceHeroSummary}</p>
                  {isServiceDetail && <a className="text-link light-link service-process-link" href="#interactive-service-flow">View our process <ArrowRight size={16} /></a>}
                  {slug === 'services' && serviceItems.length > 0 && <div className="service-hero-selector" role="group" aria-label="Select a service">
                    {serviceItems.map((service) => {
                      const Icon = service.icon;
                      return <a
                        className="service-hero-select"
                        key={service.slug}
                        href={service.link || pageUrl(service.slug)}
                      ><Icon size={20} aria-hidden="true" /><span>{serviceShortNames[service.slug] ?? service.title}</span></a>;
                    })}
                  </div>}
                </div>
                {!isServiceDetail && heroVideoCredit && <p className="hero-video-credit">{heroVideoCredit}</p>}
              </section>
            : <section className={`inner-hero${slug === 'sustainability' ? ' sustainability-hero' : ''}`}><p className="eyebrow"><span /> {siteCopy('brandName', 'VAN REGEN')} / {title}</p><h1>{title}</h1><p>{pageSummary}</p>{slug === 'sustainability' && <div className="sustainability-counter" aria-live="polite"><span className="sustainability-counter-label">E-waste collected &amp; processed</span><div><strong>{sustainabilityProcessedKg === undefined ? '—' : sustainabilityProcessedKg.toLocaleString()}</strong><span>kg</span></div><small>{sustainabilityProcessedKg === undefined ? 'Awaiting verified total' : 'Total entered from verified records'}</small></div>}</section>}
          {slug === 'social-impact' && <section className="social-impact-dashboard" id="social-impact-metrics"><div className="dashboard-intro"><p className="eyebrow"><span /> IMPACT METRICS</p><h2>{pageCopy('social_impact_heading', 'Every Contribution Creates Possibilities.')}</h2></div><div className="impact-grid" style={{ display: 'grid', width: '100%', gridTemplateColumns: 'repeat(4, minmax(0, 1fr))', columnGap: '24px', rowGap: '24px' }}>{impactMetrics.map((metric, index) => {
            const metricKey = `${metric.label || 'Impact'}-${index}`;
            const isActive = activeImpactMetric === metricKey;
            return <div className="impact-card-wrap" key={metricKey}><button type="button" className={`impact-card${isActive ? ' is-active' : ''}`} style={{ appearance: 'none', WebkitAppearance: 'none', width: '100%', minHeight: '132px', color: '#ffffff', background: '#099FAD', border: '1px solid rgba(82,223,221,.42)', borderRadius: '4px' }} aria-expanded={isActive} aria-controls="impact-description-panel" aria-label={`${metric.label}: ${metric.value}${metric.description ? '. Show description' : ''}`} onClick={() => setActiveImpactMetric((current) => current === metricKey ? null : metricKey)}><div className="impact-metric"><strong>{metric.value || '0'}</strong></div><p>{metric.label || `Impact ${index + 1}`}</p></button></div>;
          })}</div>{activeImpactMetric && (() => {
            const activeMetric = impactMetrics.find((metric, index) => `${metric.label || 'Impact'}-${index}` === activeImpactMetric);
            return activeMetric?.description ? <div id="impact-description-panel" className="impact-description-panel" role="region" aria-label={`${activeMetric.label} description`}><p>{cleanText(activeMetric.description)}</p></div> : null;
          })()}</section>}
          {contentError && <p className="api-message">{contentError}</p>}
          {detailImageUrl && !isServiceDetail && !usesMediaHero && <figure className="detail-featured-image"><img src={detailImageUrl} alt={detailMedia?.alt_text || title} loading="lazy" {...imageAttributes(detailMedia)} /></figure>}
          {isServiceDetail && <InteractiveServiceFlow
            slug={servicePage?.slug ?? slug}
            serviceName={cleanText(servicePage?.title.rendered ?? '') || serviceFlowNames[slug] || title}
          />}
          {(servicePage?.slug ?? slug) === 'e-waste-recycling' && <EwastePageContent />}
          {(servicePage?.slug ?? slug) === 'epr-documentation' && <EprPageContent />}
          {(servicePage?.slug ?? slug) === 'itad-asset-buyback' && <ItadPageContent />}
          {(servicePage?.slug ?? slug) === 'data-destruction' && <DataDestructionPageContent />}
          {(servicePage?.slug ?? slug) === 'rare-earth-minerals' && <RareEarthPageContent />}
          {isServiceDetail && serviceItems.length > 1 && <section className="related-services" aria-labelledby="related-services-heading">
            <div className="related-services-heading">
              <p className="eyebrow"><span /> RELATED SERVICES</p>
              <h2 id="related-services-heading">Explore connected resource recovery services.</h2>
            </div>
            <div className="related-service-links">
              {serviceItems.filter((service) => service.slug !== (servicePage?.slug ?? slug)).map((service) => {
                const Icon = service.icon;
                return <a href={service.link || pageUrl(service.slug)} key={service.slug}><Icon size={20} aria-hidden="true" /><span>{service.title}</span><ArrowUpRight size={17} aria-hidden="true" /></a>;
              })}
            </div>
          </section>}
          {visibleClientLogos.length > 0 && <LogoCarousel
            eyebrow="TRUSTED CLIENTS"
            title="Organisations we work with"
            description="Clients served through this service. Select a logo to visit their website."
            items={visibleClientLogos}
            reducedMotion={prefersReducedMotion}
          />}
          {pageBodyContent && !['e-waste-recycling', 'epr-documentation', 'itad-asset-buyback', 'data-destruction', 'rare-earth-minerals'].includes(servicePage?.slug ?? slug) && (slug !== 'projects' || isProjectPost) && <article className={`wordpress-content${isProjectPost ? ' projects-content' : ''}`} dangerouslySetInnerHTML={{ __html: pageBodyContent }} />}
          {isProjectPost && projectPhotos.length > 0 && <section className="project-gallery-section"><p className="eyebrow"><span /> PROJECT PHOTOS</p><PhotoCarousel title={title} photos={projectPhotos} /></section>}
          {slug === 'sustainability' && <section className="inner-calculator sustainability-calculator"><div><p className="eyebrow"><span /> MATERIAL RECOVERY MODEL</p><h2>{pageCopy('sustainability_heading', 'Model an illustrative equivalent')}</h2><p>{pageCopy('sustainability_description', 'Illustrative estimates of recovered materials and avoided emissions from collected electronic waste.')}</p><p className="sustainability-disclaimer">{pageCopy('sustainability_factor_note', 'Illustrative assumptions only. Actual material recovery and emissions outcomes require verified project data.')}</p></div><div className="calculator light-calculator"><div className="sustainability-model-controls"><label>Waste stream<select value={wasteModel} onChange={(event) => setWasteModel(event.target.value as typeof wasteModel)}><option value="mixed">Mixed electronics</option><option value="it">IT equipment</option><option value="mobile">Mobile devices</option></select></label><label>Recovery scenario<select value={recoveryScenario} onChange={(event) => setRecoveryScenario(event.target.value as typeof recoveryScenario)}><option value="conservative">Conservative</option><option value="base">Illustrative</option><option value="optimistic">Optimistic</option></select></label></div><label htmlFor="inner-volume">Electronic waste collected <strong>{wasteKg.toLocaleString()} kg</strong></label><input id="inner-volume" type="range" min="1000" max="100000" step="1000" value={wasteKg} onChange={(event) => setWasteKg(Number(event.target.value))} /><div className="sustainability-results" aria-live="polite"><div><strong>{formatModelEstimate(estimatedMetalsKg, 'kg')}</strong><span>Estimated metals recovered</span></div><div><Leaf size={18} /><strong>{formatModelEstimate(estimatedCo2eKg, 'kg CO2e')}</strong><span>Illustrative CO2e avoided</span></div><div><strong>{formatModelEstimate(estimatedEnergyKwh, 'kWh')}</strong><span>Estimated energy recovered</span></div><div><strong>{formatModelEstimate(estimatedLandfillKg, 'kg')}</strong><span>Estimated landfill diverted</span></div><div><strong>{formatModelEstimate(estimatedWaterLitres, 'L')}</strong><span>Illustrative water savings</span></div></div><p className="sustainability-assumptions">{sustainabilityModelNote}</p></div></section>}
          {slug === 'projects' && <>
            <section className="project-list"><p className="eyebrow"><span /> PROJECTS</p><h2>{pageCopy('projects_section_heading', 'Selected projects')}</h2><p>{projects.length ? pageCopy('projects_section_description', 'Explore project work and case studies published by Van Regen.') : pageCopy('projects_empty_description', 'Verified project details will appear here once they are added in WordPress.')}</p><div className="project-grid">{projects.map((item) => <ProjectCard project={item} key={item.id} />)}</div></section>
            <section className="project-gallery-section">
              <div className="project-gallery-intro">
                <p className="eyebrow"><span /> GALLERY</p>
                <h2>{pageCopy('projects_gallery_heading', 'Project gallery')}</h2>
              </div>
              {hasProjectGalleryPhotos ? <div className="project-gallery-groups">
                {projectGalleryGroups.map(({ project, photos }) => <button
                  className="project-gallery-card"
                  type="button"
                  key={project.id}
                  onClick={() => setActiveGallery({ title: cleanText(project.title.rendered), photos })}
                  aria-label={`Open ${cleanText(project.title.rendered)} photo gallery`}
                >
                  <img src={photos[0]} alt={`${cleanText(project.title.rendered)} project gallery preview`} loading="lazy" decoding="async" />
                  <span>{cleanText(project.title.rendered)}</span>
                  <ArrowUpRight size={20} aria-hidden="true" />
                </button>)}
                {pageGalleryPhotos.length > 0 && <button
                  className="project-gallery-card"
                  type="button"
                  onClick={() => setActiveGallery({ title: 'More from our work', photos: [...new Set(pageGalleryPhotos)] })}
                  aria-label="Open additional project photos"
                >
                  <img src={pageGalleryPhotos[0]} alt="Additional Van Regen project gallery preview" loading="lazy" decoding="async" />
                  <span>More from our work</span>
                  <ArrowUpRight size={20} aria-hidden="true" />
                </button>}
              </div> : <p className="project-gallery-empty">{pageCopy('projects_gallery_empty', 'Gallery photos will appear here once they are added in WordPress.')}</p>}
            </section>
          </>}
          {slug === 'social-impact' && showPartnerCarousel && visiblePartnerLogos.length > 0 && <LogoCarousel
            eyebrow="OUR PARTNERS"
            title="Partnerships that create impact"
            description="Organisations supporting responsible recovery and community initiatives. Select a logo to visit their website."
            items={visiblePartnerLogos}
            reducedMotion={prefersReducedMotion}
          />}
          {slug === 'social-impact' && <section className="contact-section" id="impact-partnership"><div className="contact-intro"><p className="eyebrow"><span /> PARTNERSHIP</p><h2>Let's Create an Impact Together.</h2><p>Tell us how you would like to collaborate with VAN REGEN.</p></div><form className="inquiry-form" onSubmit={submitInquiry}>
            {formState === 'sent' ? <div className="form-success" role="status"><Check size={22} /><div><strong>Thank you for your partnership inquiry.</strong><p>The team will follow up using the contact details you provided.</p></div></div> : <>
              <div className="form-row"><label>Name<input required autoComplete="name" value={inquiry.name} onChange={(event) => updateInquiry('name', event.target.value)} /></label><label>Email address<input required type="email" autoComplete="email" value={inquiry.email} onChange={(event) => updateInquiry('email', event.target.value)} /></label></div>
              <div className="form-row"><label>Organisation<input required autoComplete="organization" value={inquiry.company} onChange={(event) => updateInquiry('company', event.target.value)} /></label><label>Phone<input type="tel" autoComplete="tel" value={inquiry.phone} onChange={(event) => updateInquiry('phone', event.target.value)} /></label></div>
              <label htmlFor="social-partnership-interest">Partnership interest
                <select id="social-partnership-interest" required value={inquiry.message ? inquiry.message.split('\n')[0] : ''} onChange={(event) => updateInquiry('message', event.target.value)}>
                  <option value="">Select partnership type</option>
                  <option value="Corporate CSR Partnership">Corporate CSR Partnership</option>
                  <option value="Schools & NGO Collaborations">Schools &amp; NGO Collaborations</option>
                  <option value="Donate Reusable Devices">Donate Reusable Devices</option>
                  <option value="Volunteer With Us">Volunteer With Us</option>
                  <option value="Other partnership opportunity">Other partnership opportunity</option>
                </select>
              </label>
              <label>Tell us more
                <textarea value={inquiry.message} onChange={(event) => updateInquiry('message', event.target.value)} placeholder="Describe your partnership interest or how you'd like to collaborate..." />
              </label>
              <label className="consent"><input type="checkbox" required checked={inquiry.consent} onChange={(event) => updateInquiry('consent', event.target.checked)} /><span>I consent to be contacted about this partnership inquiry</span></label>
              {formError && <p className="form-error">{formError}</p>}
              <button className="button button-lime" type="submit" disabled={formState === 'sending'}>Submit Partnership Enquiry {formState === 'sending' && '...'}</button>
            </>}
          </form></section>}
          {(slug === 'contact' || slug === 'contact-quote') && <section className="contact-section"><div className="contact-intro"><p className="eyebrow"><span /> {slug === 'contact-quote' ? 'REQUEST A QUOTE' : 'GET IN TOUCH'}</p><h2>{contactFormHeading}</h2><p>{contactFormDescription}</p><div className="contact-details"><address><MapPin size={18} /><span>{pageCopy('contact_address', 'Plant Gat No. 182, Baramati Road, Near Palkhi Mahamarg, Patas, Tal. Daund, Dist. Pune, Maharashtra - 412219')}</span></address>{contactEmails.map((email) => <a href={`mailto:${email}`} key={email}><Mail size={18} /><span>{email}</span></a>)}{contactPhones.map((phone) => <a href={`tel:${phone.replace(/[^\d+]/g, '')}`} key={phone}><Phone size={18} /><span>{phone}</span></a>)}</div><div className="contact-note"><ShieldCheck size={18} /><span>{pageCopy('contact_privacy_note', 'Your information is used to respond to this inquiry. Please do not include sensitive personal information.')}</span></div></div><form className="inquiry-form" onSubmit={submitInquiry}>
            {formState === 'sent' ? <div className="form-success" role="status"><Check size={22} /><div><strong>{formSuccessMessage}</strong><p>The team will follow up using the contact details you provided.</p></div></div> : <>
              <div className="form-row"><label>Your name<input required autoComplete="name" value={inquiry.name} onChange={(event) => updateInquiry('name', event.target.value)} /></label><label>Company<input required autoComplete="organization" value={inquiry.company} onChange={(event) => updateInquiry('company', event.target.value)} /></label></div>
              <div className="form-row"><label>Work email<input required type="email" autoComplete="email" value={inquiry.email} onChange={(event) => updateInquiry('email', event.target.value)} /></label><label>Phone<input required type="tel" autoComplete="tel" value={inquiry.phone} onChange={(event) => updateInquiry('phone', event.target.value)} /></label></div>
              {slug === 'contact-quote' && <div className="inquiry-services">
                <p className="inquiry-products-heading">Services, products and quantities</p>
                {inquiry.services.map((selection, serviceIndex) => {
                  const selectedService = serviceItems.find((service) => service.title === selection.service);
                  const selectedServicesElsewhere = new Set(inquiry.services
                    .filter((_, index) => index !== serviceIndex)
                    .map((service) => service.service));
                  const availableServices = serviceItems.filter((service) => (
                    service.title === selection.service || !selectedServicesElsewhere.has(service.title)
                  ));
                  const productChoices = selectedService
                    ? [...(selectedService.products ?? []), 'Other / not listed']
                    : [];
                  const canAddProduct = Boolean(selectedService) && selection.products.length < productChoices.length;

                  return <section className="inquiry-service-group" key={`inquiry-service-${serviceIndex}`}>
                    <div className="inquiry-service-heading">
                      <label htmlFor={`inquiry-service-${serviceIndex}`}>Service
                        <select
                          id={`inquiry-service-${serviceIndex}`}
                          required
                          value={selection.service}
                          onChange={(event) => selectInquiryService(serviceIndex, event.target.value)}
                        >
                          <option value="">Select a service</option>
                          {availableServices.map((service) => <option value={service.title} key={service.slug}>{service.title}</option>)}
                        </select>
                      </label>
                      {serviceIndex > 0 && <button className="inquiry-product-remove" type="button" onClick={() => removeInquiryService(serviceIndex)}>Remove service</button>}
                    </div>
                    <div className="inquiry-product-list">
                      {selection.products.map((productSelection, productIndex) => {
                        const selectedProductsElsewhere = new Set(selection.products
                          .filter((_, index) => index !== productIndex)
                          .map((product) => product.product));
                        const availableProducts = productChoices.filter((product) => (
                          product === productSelection.product || !selectedProductsElsewhere.has(product)
                        ));
                        return <div className="form-row inquiry-product-row" key={`inquiry-product-${serviceIndex}-${productIndex}`}>
                          <label htmlFor={`inquiry-product-${serviceIndex}-${productIndex}`}>Product / asset
                            <select
                              id={`inquiry-product-${serviceIndex}-${productIndex}`}
                              required
                              disabled={!selectedService}
                              value={productSelection.product}
                              onChange={(event) => updateInquiryProduct(serviceIndex, productIndex, 'product', event.target.value)}
                            >
                              <option value="">{selectedService ? 'Select a product or asset' : 'Select a service first'}</option>
                              {availableProducts.map((product) => <option value={product} key={product}>{product === 'Other / not listed' ? 'Other / not listed — describe below' : product}</option>)}
                            </select>
                          </label>
                          <label htmlFor={`inquiry-quantity-${serviceIndex}-${productIndex}`}>Quantity
                            <input
                              id={`inquiry-quantity-${serviceIndex}-${productIndex}`}
                              type="number"
                              min="1"
                              step="1"
                              required
                              disabled={!selectedService}
                              value={productSelection.quantity}
                              onChange={(event) => updateInquiryProduct(serviceIndex, productIndex, 'quantity', event.target.value)}
                            />
                          </label>
                          {productIndex > 0 && <button className="inquiry-product-remove" type="button" onClick={() => removeInquiryProduct(serviceIndex, productIndex)}>Remove product</button>}
                        </div>;
                      })}
                    </div>
                    <button className="inquiry-product-add" type="button" disabled={!canAddProduct} onClick={() => addInquiryProduct(serviceIndex)}>+ Add product to this service</button>
                    <p className="inquiry-products-note">Choose each product once. Select “Other / not listed” and describe it in your message if needed.</p>
                  </section>;
                })}
                <button className="inquiry-product-add" type="button" disabled={!canAddInquiryService} onClick={addInquiryService}>+ Add another service</button>
              </div>}
              <label htmlFor="inquiry-message">How can we help?<textarea id="inquiry-message" required rows={5} value={inquiry.message} onChange={(event) => updateInquiry('message', event.target.value)} /></label>
              <label className="honeypot" aria-hidden="true">Leave this field empty<input tabIndex={-1} autoComplete="off" value={inquiry.website} onChange={(event) => updateInquiry('website', event.target.value)} /></label>
              <label className="consent"><input required type="checkbox" checked={inquiry.consent} onChange={(event) => updateInquiry('consent', event.target.checked)} /><span>I agree to be contacted about this inquiry.</span></label>
              {formError && <p className="form-error" role="alert">{formError}</p>}
              <button className="button button-dark" type="submit" disabled={formState === 'sending'}>{formState === 'sending' ? 'Sending...' : 'Send inquiry'} <ArrowRight size={17} /></button>
            </>}</form></section>}
          {!isServiceDetail && !content && !['services', 'sustainability', 'projects', 'contact', 'contact-quote', 'social-impact'].includes(slug) && <section className="page-placeholder"><p>Page content is ready to be managed in the WordPress editor.</p><a className="text-link dark-link" href={pageUrl('contact')}>Discuss a project <ArrowRight size={16} /></a></section>}
        </main>
      )}

      <footer className="site-footer">
        <div className="footer-top">
          <div className="footer-about">
            <a className="brand footer-brand" href={pageUrl('home')}>
              <span className="brand-mark"><img className="brand-logo" src={api?.logoUrl || defaultLogo} alt="" width={768} height={768} decoding="async" /></span>
              <span className="brand-name">{siteCopy('brandName', 'VAN REGEN')}<small>{siteCopy('brandTagline', 'RESPONSIBLE RESOURCE RECOVERY')}</small></span>
            </a>
            <p>{siteCopy('footerStatement', 'Resource recovery for a world\nthat keeps moving.').split('\n').map((line, index) => <Fragment key={line + index}>{index > 0 && <br />}{line}</Fragment>)}</p>
          </div>
          <nav className="footer-column footer-explore" aria-label="Footer navigation">
            <h2>Explore</h2>
            {navigationItems.map((item) => <a key={item.id} href={item.url} target={item.target || undefined}>{cleanText(item.title)} <ArrowUpRight size={13} /></a>)}
          </nav>
          <div className="footer-column footer-services">
            <h2>Services</h2>
            {(navigationItems.find((item) => cleanText(item.title).toLowerCase() === 'services')?.children ?? [])
              .filter((item) => cleanText(item.title).length > 0)
              .map((item) => <a key={item.id} href={item.url} target={item.target || undefined}>{cleanText(item.title)} <ArrowUpRight size={13} /></a>)}
          </div>
          <div className="footer-cta-card">
            <span>READY TO PLAN YOUR NEXT STEP?</span>
            <h2>Let’s move materials forward.</h2>
            <p>Share your requirements and our team can help define the right scope.</p>
            <a className="footer-contact" href={pageUrl('contact')}>{siteCopy('footerCta', 'Start a conversation')} <ArrowUpRight size={17} /></a>
          </div>
        </div>
        <div className="footer-bottom">
          <span>© {new Date().getFullYear()} {siteCopy('companyName', 'VAN REGEN PRIVATE LIMITED')}</span>
          <p className="footer-credit">{siteCopy('footerCredit', 'Website By Money Way Digital Marketing Solutions')}</p>
        </div>
      </footer>
      {activeGallery && <div className="gallery-modal" role="dialog" aria-modal="true" aria-labelledby="gallery-modal-title" onClick={() => setActiveGallery(null)}>
        <div className="gallery-modal-panel" onClick={(event) => event.stopPropagation()}>
          <div className="gallery-modal-header">
            <h2 id="gallery-modal-title">{activeGallery.title}</h2>
            <button type="button" ref={galleryCloseRef} onClick={() => setActiveGallery(null)} aria-label="Close gallery"><X size={24} /></button>
          </div>
          <PhotoCarousel title={activeGallery.title} photos={activeGallery.photos} />
        </div>
      </div>}
    </div>
  );
}

export default App;
