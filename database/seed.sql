-- Seed the 3 demo ebooks from the original index.html
-- NOTE: cover_path values assume you downloaded the covers into storage/covers/
-- Adjust paths if your storage directory differs.

INSERT INTO ebooks (title, slug, description, price_cents, currency, cover_url, cover_path, file_path, active)
VALUES
(
  'Systems Architecture',
  'systems-architecture',
  'Master the art of building scalable, resilient digital infrastructures from the ground up.',
  4900,
  'USD',
  '',
  'storage/covers/systems-architecture.jpg',
  NULL,
  1
),
(
  'The Minimalist Mind',
  'the-minimalist-mind',
  'Discover how simplicity can become a competitive advantage in modern product development.',
  3500,
  'USD',
  '',
  'storage/covers/the-minimalist-mind.jpg',
  NULL,
  1
),
(
  'Computational Fluidity',
  'computational-fluidity',
  'A deep dive into advanced algorithms and their application in real-time processing.',
  5400,
  'USD',
  '',
  'storage/covers/computational-fluidity.jpg',
  NULL,
  1
);

