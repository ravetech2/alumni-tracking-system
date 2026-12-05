-- Run once on an existing alumni_tracking database.
USE alumni_tracking;
ALTER TABLE testimonials
  MODIFY message TEXT NULL,
  ADD COLUMN program VARCHAR(150) DEFAULT NULL AFTER batch_label,
  ADD COLUMN testimonial_type ENUM('text','video') NOT NULL DEFAULT 'text' AFTER message,
  ADD COLUMN video_path VARCHAR(255) DEFAULT NULL AFTER testimonial_type;
CREATE INDEX idx_testimonial_type ON testimonials(testimonial_type);
