<?php

/**
 * Ernest Gateway Education Services - Site Content Model
 * 
 * Manages loading, updating, and persisting dynamic website information
 * including contact info, hero banners, about us content, staff members,
 * services, announcements, and testimonials.
 */

class SiteContent
{
    private string $filePath;
    private array $data = [];

    public function __construct(?string $filePath = null)
    {
        if ($filePath === null) {
            $this->filePath = dirname(__DIR__, 2) . '/data/site_content.json';
        } else {
            $this->filePath = $filePath;
        }
        $this->load();
    }

    /**
     * Loads the content from the JSON file or initializes defaults.
     */
    public function load(): array
    {
        if (file_exists($this->filePath)) {
            $raw = @file_get_contents($this->filePath);
            if ($raw !== false && !empty(trim($raw))) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $this->data = $this->mergeWithDefaults($decoded);
                    return $this->data;
                }
            }
        }

        $this->data = $this->getDefaults();
        $this->save();
        return $this->data;
    }

    /**
     * Returns full content or a specific section.
     */
    public function get(?string $section = null)
    {
        if ($section === null) {
            return $this->data;
        }
        return $this->data[$section] ?? null;
    }

    /**
     * Updates an entire section with new key-value data.
     */
    public function updateSection(string $section, array $sectionData): bool
    {
        if (!isset($this->data[$section])) {
            $this->data[$section] = [];
        }

        if (is_array($this->data[$section])) {
            $this->data[$section] = array_merge($this->data[$section], $sectionData);
        } else {
            $this->data[$section] = $sectionData;
        }

        $this->data['last_updated'] = date('c');
        return $this->save();
    }

    /**
     * Replaces a specific list-based section (e.g. hero_slides, administrators, services, testimonials).
     */
    public function setList(string $section, array $items): bool
    {
        $this->data[$section] = array_values($items);
        $this->data['last_updated'] = date('c');
        return $this->save();
    }

    /**
     * Adds an item to a list section with an auto-incrementing ID.
     */
    public function addListItem(string $section, array $item): int
    {
        if (!isset($this->data[$section]) || !is_array($this->data[$section])) {
            $this->data[$section] = [];
        }

        $maxId = 0;
        foreach ($this->data[$section] as $existing) {
            if (isset($existing['id']) && (int)$existing['id'] > $maxId) {
                $maxId = (int)$existing['id'];
            }
        }

        $newId = $maxId + 1;
        $item['id'] = $newId;
        $this->data[$section][] = $item;
        $this->data['last_updated'] = date('c');
        $this->save();

        return $newId;
    }

    /**
     * Updates a single item by ID within a list section.
     */
    public function updateListItem(string $section, int $id, array $updatedFields): bool
    {
        if (!isset($this->data[$section]) || !is_array($this->data[$section])) {
            return false;
        }

        $found = false;
        foreach ($this->data[$section] as $idx => $item) {
            if (isset($item['id']) && (int)$item['id'] === $id) {
                $this->data[$section][$idx] = array_merge($item, $updatedFields, ['id' => $id]);
                $found = true;
                break;
            }
        }

        if ($found) {
            $this->data['last_updated'] = date('c');
            return $this->save();
        }

        return false;
    }

    /**
     * Deletes an item by ID from a list section.
     */
    public function deleteListItem(string $section, int $id): bool
    {
        if (!isset($this->data[$section]) || !is_array($this->data[$section])) {
            return false;
        }

        $initialCount = count($this->data[$section]);
        $this->data[$section] = array_values(array_filter(
            $this->data[$section],
            fn($item) => !isset($item['id']) || (int)$item['id'] !== $id
        ));

        if (count($this->data[$section]) < $initialCount) {
            $this->data['last_updated'] = date('c');
            return $this->save();
        }

        return false;
    }

    /**
     * Persists the current data to the JSON storage file with atomic locking.
     */
    public function save(): bool
    {
        $dir = dirname($this->filePath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }

        $json = json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }

        $result = @file_put_contents($this->filePath, $json, LOCK_EX);
        return $result !== false;
    }

    /**
     * Returns sanitized public website data.
     */
    public function getPublicData(): array
    {
        return [
            'general'        => $this->data['general'] ?? [],
            'social'         => $this->data['social'] ?? [],
            'announcement'   => $this->data['announcement'] ?? [],
            'hero_slides'    => $this->data['hero_slides'] ?? [],
            'about'          => $this->data['about'] ?? [],
            'administrators' => $this->data['administrators'] ?? [],
            'services'       => $this->data['services'] ?? [],
            'testimonials'   => $this->data['testimonials'] ?? [],
            'admissions_info'=> $this->data['admissions_info'] ?? [],
            'last_updated'   => $this->data['last_updated'] ?? date('c')
        ];
    }

    /**
     * Merges loaded data with defaults to ensure all required fields exist.
     */
    private function mergeWithDefaults(array $loaded): array
    {
        $defaults = $this->getDefaults();

        foreach ($defaults as $key => $defaultVal) {
            if (!isset($loaded[$key])) {
                $loaded[$key] = $defaultVal;
            } elseif (is_array($defaultVal) && !array_is_list($defaultVal)) {
                $loaded[$key] = array_merge($defaultVal, $loaded[$key]);
            }
        }

        return $loaded;
    }

    /**
     * Provides comprehensive default website content.
     */
    public function getDefaults(): array
    {
        return [
            'general' => [
                'school_name'      => 'Ernest Gateway Education Services',
                'motto'            => 'THE LIGHT OF THE WORLD',
                'tagline'          => 'Quality Education for a Brighter Future',
                'phone_primary'    => '+256 7098 01 722',
                'phone_secondary'  => '+256 760 8679 60',
                'phone_tertiary'   => '+256 780 9234 55',
                'email_primary'    => 'info@gatewayeducationservices.sc.ug',
                'email_secondary'  => 'gatewayeducationservices@gmail.com',
                'address_physical' => 'Kawuku-Bwerenga, Entebbe, Uganda',
                'address_postal'   => 'Entebbe Katabi, plot 198, P.O.BOX 700285 Entebbe, UG',
                'working_hours'    => 'Mon - Fri: 8:00 AM - 5:00 PM | Sat: 9:00 AM - 1:00 PM',
                'copyright_text'   => '© 2026 Ernest Gateway Education Services. All rights reserved.'
            ],
            'social' => [
                'facebook'  => 'https://facebook.com',
                'twitter'   => 'https://twitter.com',
                'instagram' => 'https://instagram.com',
                'linkedin'  => 'https://linkedin.com',
                'whatsapp'  => '+256709801722'
            ],
            'announcement' => [
                'enabled' => true,
                'badge'   => 'Admissions Open',
                'text'    => 'Admissions for the 2026/2027 academic year are ongoing! Apply online today.',
                'link'    => 'addmission.html'
            ],
            'hero_slides' => [
                [
                    'id'          => 1,
                    'title'       => 'Quality Education for a Brighter Future',
                    'subtitle'    => 'Nurturing creative, critical thinkers prepared for an ever-changing world',
                    'image'       => 'assets/images/real.jpg',
                    'button_text' => 'Enroll Now',
                    'button_link' => 'addmission.html'
                ],
                [
                    'id'          => 2,
                    'title'       => 'State-of-the-Art Facilities',
                    'subtitle'    => 'Providing an excellent learning environment for all students',
                    'image'       => 'assets/images/real2.jpg',
                    'button_text' => 'View Gallery',
                    'button_link' => 'Gallery.html'
                ],
                [
                    'id'          => 3,
                    'title'       => 'Holistic Education Approach',
                    'subtitle'    => 'Developing well-rounded individuals through diverse programs',
                    'image'       => 'assets/images/lil.jpg',
                    'button_text' => 'Learn More',
                    'button_link' => 'aboutus.html'
                ]
            ],
            'about' => [
                'founding_year' => '2011',
                'story_intro'   => 'Founded in 2011, Ernest Gateway Education Services opened its doors to bring quality education to the people of Uganda. Our passion for education, combined with constant innovation and fresh perspectives, continues to drive our success in nurturing future leaders.',
                'story_body'    => 'Welcome to Ernest Gateway Education Services, a Christian-founded institution nestled in the heart of Bwerenga, along Entebbe Road. Our journey began with a vision that transcends conventional education. We believe in holistic education, where not only academic prowess but also spiritual and character development are paramount.',
                'vision'        => 'To inspire a love of learning that extends beyond the classroom, fostering a culture of innovation, creativity, and critical thinking. We empower students to become confident, compassionate, and engaged global citizens, prepared to make a positive difference in the world.',
                'mission'       => 'Empowering students to become curious, creative, and critical thinkers, preparing them for a lifetime of learning and success. Igniting a passion for knowledge, fostering a love of learning, and inspiring students to reach their full potential.',
                'holistic_text' => 'At Ernest Gateway Education Services, we redefine education by placing a strong emphasis on providing a holistic learning experience that goes beyond traditional academics. Our commitment extends to co-curricular, extracurricular, and super-curricular activities, shaping well-rounded individuals equipped with essential life skills and a passion for continuous growth.',
                'stats'         => [
                    'years'     => '15+',
                    'students'  => '1,200+',
                    'teachers'  => '85+',
                    'pass_rate' => '99.8%'
                ]
            ],
            'administrators' => [
                [
                    'id'    => 1,
                    'name'  => 'Mr. Luswata Aaron',
                    'title' => 'Headmaster',
                    'image' => 'assets/images/hm.jpg',
                    'bio'   => 'Leading our academic community with visionary leadership and commitment to excellence.'
                ],
                [
                    'id'    => 2,
                    'name'  => 'Mr. Ahimbisibwe Ray',
                    'title' => 'Deputy Headmaster',
                    'image' => 'assets/images/ddhm.jpg',
                    'bio'   => 'Overseeing student discipline, holistic welfare, and vibrant campus operations.'
                ],
                [
                    'id'    => 3,
                    'name'  => 'Mrs. Owor Anna',
                    'title' => 'Director of Studies',
                    'image' => 'assets/images/dos.jpg',
                    'bio'   => 'Steering modern curricula, instructional standards, and academic performance.'
                ]
            ],
            'services' => [
                [
                    'id'          => 1,
                    'title'       => 'Conducive Learning Environment',
                    'description' => 'Our classrooms are designed to foster concentration and creativity, providing the perfect setting for academic excellence.',
                    'image'       => 'assets/images/2222.jpg',
                    'icon'        => 'fas fa-chalkboard-teacher'
                ],
                [
                    'id'          => 2,
                    'title'       => 'Well-equipped Library',
                    'description' => 'A resource-rich library that supports research, reading culture, and independent learning among our students.',
                    'image'       => 'assets/images/lib.jpg',
                    'icon'        => 'fas fa-book-reader'
                ],
                [
                    'id'          => 3,
                    'title'       => 'Efficient Transportation',
                    'description' => 'Safe and reliable school buses ensuring punctuality and convenience for our students and staff.',
                    'image'       => 'assets/images/bus.jpg',
                    'icon'        => 'fas fa-bus'
                ],
                [
                    'id'          => 4,
                    'title'       => 'Personalized Learning',
                    'description' => 'Our teaching methods cater to individual learning styles, ensuring every student achieves their full potential.',
                    'image'       => 'assets/images/nini.jpg',
                    'icon'        => 'fas fa-user-graduate'
                ],
                [
                    'id'          => 5,
                    'title'       => 'Sports Programs',
                    'description' => 'Comprehensive sports facilities and programs to promote physical fitness and teamwork.',
                    'image'       => 'assets/images/IMG-20240712-WA0004.jpg',
                    'icon'        => 'fas fa-futbol'
                ],
                [
                    'id'          => 6,
                    'title'       => 'Cultural Activities',
                    'description' => 'Music, Dance and Drama competitions that nurture talent and cultural appreciation.',
                    'image'       => 'assets/images/mdd.jpg',
                    'icon'        => 'fas fa-theater-masks'
                ]
            ],
            'testimonials' => [
                [
                    'id'     => 1,
                    'name'   => 'Mrs. Nakato',
                    'role'   => 'Parent',
                    'quote'  => 'Gateway has provided my child with an excellent education and a nurturing environment. The teachers are dedicated and the facilities are top-notch.',
                    'rating' => 5
                ],
                [
                    'id'     => 2,
                    'name'   => 'David K.',
                    'role'   => 'Alumni',
                    'quote'  => "I've grown so much academically and personally at Gateway. The holistic approach to education has prepared me well for university and beyond.",
                    'rating' => 5
                ],
                [
                    'id'     => 3,
                    'name'   => 'Mr. Ssemwogerere',
                    'role'   => 'Parent',
                    'quote'  => 'The balance between academics and extracurricular activities at Gateway is perfect. My child is thriving in both areas and loves going to school.',
                    'rating' => 5
                ]
            ],
            'admissions_info' => [
                'status'          => 'Open',
                'current_term'    => 'Academic Year 2026/2027',
                'application_fee' => 'UGX 50,000',
                'deadline'        => 'Rolling Admissions',
                'contact_person'  => 'Admissions Office'
            ],
            'last_updated' => date('c')
        ];
    }
}
