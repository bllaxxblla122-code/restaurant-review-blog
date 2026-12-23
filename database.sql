-- Restaurant Review Blog: databaza restaurant_review_db
-- Importoje te phpMyAdmin (Import) ose: mysql -u root < database.sql
-- Kujdes: skedari i fshin tabelat ekzistuese të kësaj databaze dhe i krijon nga e para.

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS restaurant_review_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE restaurant_review_db;

DROP TABLE IF EXISTS images;
DROP TABLE IF EXISTS posts;
DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS restaurants;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- Përdoruesit. Kolona password ruan vetëm hash-in nga password_hash().
CREATE TABLE users (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(190) NOT NULL,
    password   VARCHAR(255) NOT NULL,
    role       ENUM('admin', 'user') NOT NULL DEFAULT 'user',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- categories -> restaurants (1:N). Kategoria nuk fshihet sa ka restorante.
CREATE TABLE restaurants (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    name        VARCHAR(100) NOT NULL,
    city        VARCHAR(60)  NOT NULL,
    address     VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    image       VARCHAR(100) NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_restaurants_category (category_id),
    KEY idx_restaurants_city (city),
    CONSTRAINT fk_restaurants_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- restaurants -> reviews dhe users -> reviews (1:N).
-- Një përdorues mund të ketë vetëm një vlerësim për restorant.
CREATE TABLE reviews (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    restaurant_id INT UNSIGNED NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    rating        TINYINT UNSIGNED NOT NULL,
    comment       TEXT NOT NULL,
    status        ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_restaurant_user (restaurant_id, user_id),
    KEY idx_reviews_user (user_id),
    KEY idx_reviews_status (status),
    CONSTRAINT fk_reviews_restaurant
        FOREIGN KEY (restaurant_id) REFERENCES restaurants (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- restaurants -> posts dhe users -> posts (1:N).
-- Restoranti nuk fshihet sa ka artikuj blogu.
CREATE TABLE posts (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    restaurant_id INT UNSIGNED NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    title         VARCHAR(150) NOT NULL,
    content       TEXT NOT NULL,
    status        ENUM('draft', 'published') NOT NULL DEFAULT 'draft',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_posts_restaurant (restaurant_id),
    KEY idx_posts_user (user_id),
    KEY idx_posts_status (status),
    CONSTRAINT fk_posts_restaurant
        FOREIGN KEY (restaurant_id) REFERENCES restaurants (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_posts_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fotot e ngarkuara nga admini kur faqja është në hosting (te XAMPP ruhen në uploads/).
CREATE TABLE images (
    name       VARCHAR(100) NOT NULL,
    data       MEDIUMBLOB   NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Të dhëna demo (fiktive)
-- Admin:      admin@demo.test / Admin123!
-- Përdoruesit: arta@, blerim@, drita@, ermal@demo.test / User123!
INSERT INTO users (id, name, email, password, role, created_at) VALUES
    (1, 'Admin Demo',      'admin@demo.test',  '$2y$10$FDonqX1iJ0M7aT86yPaQ1.104f9MvNEErib4/IAbpbDWPlDUalyVe', 'admin', '2026-10-01 09:00:00'),
    (2, 'Arta Berisha',    'arta@demo.test',   '$2y$10$xBxsRa3XWsooBhm0zzxdZe5XyDcDh7R9FCRh5wc2doAXpNOmkOJpm', 'user',  '2026-10-03 18:20:00'),
    (3, 'Blerim Hoxha',    'blerim@demo.test', '$2y$10$xBxsRa3XWsooBhm0zzxdZe5XyDcDh7R9FCRh5wc2doAXpNOmkOJpm', 'user',  '2026-10-05 12:10:00'),
    (4, 'Drita Krasniqi',  'drita@demo.test',  '$2y$10$xBxsRa3XWsooBhm0zzxdZe5XyDcDh7R9FCRh5wc2doAXpNOmkOJpm', 'user',  '2026-10-09 20:45:00'),
    (5, 'Ermal Gashi',     'ermal@demo.test',  '$2y$10$xBxsRa3XWsooBhm0zzxdZe5XyDcDh7R9FCRh5wc2doAXpNOmkOJpm', 'user',  '2026-10-12 08:30:00');

INSERT INTO categories (id, name) VALUES
    (1, 'Tradicionale'),
    (2, 'Pica & Pasta'),
    (3, 'Peshk & fruta deti'),
    (4, 'Grill & qebaptore'),
    (5, 'Kafe & ëmbëlsira');

INSERT INTO restaurants (id, category_id, name, city, address, description, image, created_at) VALUES
    (1, 1, 'Oda e Gjyshes', 'Prishtinë', 'Rr. e Blirit 14',
     'Restorant i vogël me oda tradicionale, sofra të ulëta dhe gatime shtëpie. Flija piqet çdo ditë nën saç, ndërsa tavat dalin direkt nga furra me dru.\n\nStafi është i ngrohtë dhe porcionet janë bujare. Rekomandohet rezervimi për fundjavë.',
     'v4.png', '2026-10-02 10:00:00'),
    (2, 2, 'Furra e Gurit', 'Prizren', 'Rr. e Mullirit 7',
     'Pica me brumë që pushon 48 orë dhe piqet në furrë guri. Menyja ka edhe pasta të freskëta të bëra në vend.\n\nTerrasa sheh nga lumi dhe mbrëmjeve mbushet shpejt.',
     'v1.png', '2026-10-02 10:05:00'),
    (3, 3, 'Lumi i Bardhë', 'Pejë', 'Rr. e Lumit 22',
     'Troftë e freskët nga burimet e afërta, e përgatitur në skarë ose në tavë me perime. Ambient i qetë me tavolina pranë ujit.\n\nPjatat e ditës ndryshojnë sipas peshkut që vjen në mëngjes.',
     'v3.png', '2026-10-02 10:10:00'),
    (4, 4, 'Qebaptorja te Ura', 'Gjakovë', 'Rr. e Zejtarëve 9',
     'Qebapa, pleskavica dhe sallatë shope në një qebaptore të thjeshtë e gjithmonë plot. Buka piqet në vend dhe ajvari është i shtëpisë.\n\nShërbim i shpejtë dhe çmime të arsyeshme.',
     'v6.png', '2026-10-02 10:15:00'),
    (5, 5, 'Kafe Qilimi', 'Prishtinë', 'Rr. e Lulishtes 2',
     'Kafene me qilima të vjetër në mure, makiato të fortë dhe ëmbëlsira tradicionale. Bakllavaja dhe trileçja bëhen çdo mëngjes.\n\nVend i mirë për punë me laptop gjatë ditës.',
     'v2.png', '2026-10-02 10:20:00'),
    (6, 1, 'Shtëpia e Bletës', 'Prizren', 'Rr. e Kodrës 11',
     'Restorant familjar në një shtëpi të vjetër guri, me mjaltë nga kosheret e vetë pronarëve. Specialiteti është mishi i pjekur ngadalë me perime stine.\n\nNë verë shërbehet në oborrin me hardhi.',
     'v7.png', '2026-10-02 10:25:00'),
    (7, 2, 'Trattoria Kalaja', 'Prishtinë', 'Rr. e Kalasë 4',
     'Trattoria me pasta, rizoto dhe pica me brumë të hollë. Vera shtëpie zgjidhet nga kantina vendore.\n\nAmbient i ngrohtë për darka të qeta.',
     'v8.png', '2026-10-02 10:30:00'),
    (8, 3, 'Peshku i Liqenit', 'Shkodër', 'Rr. e Liqenit 30',
     'Krap dhe ngjala nga liqeni, të gatuara sipas recetave të vjetra të zonës. Tavolinat janë mbi një platformë druri buzë ujit.\n\nHapet nga prilli deri në tetor.',
     'v5.png', '2026-11-20 09:00:00');

INSERT INTO reviews (restaurant_id, user_id, rating, comment, status, created_at, updated_at) VALUES
    (1, 2, 5, 'Flija më e mirë që kam ngrënë jashtë shtëpisë. Stafi shumë i sjellshëm dhe gjithçka erdhi e nxehtë.', 'approved', '2026-10-15 14:20:00', NULL),
    (1, 3, 4, 'Ushqim i shijshëm dhe porcione të mëdha. U desh të prisnim pak për tavolinë të shtunën.', 'approved', '2026-10-21 19:05:00', NULL),
    (1, 4, 5, 'Tava e kosit ishte perfekte. Ambienti të kthen te shtëpia e gjyshes, siç thotë edhe emri.', 'approved', '2026-11-02 13:40:00', NULL),
    (2, 2, 4, 'Brumë i lehtë dhe salcë domatesh e freskët. Terrasa në mbrëmje është shumë e bukur.', 'approved', '2026-10-18 20:10:00', NULL),
    (2, 5, 5, 'Pica me kërpudha dhe proshutë ishte e jashtëzakonshme. Do të kthehem patjetër.', 'approved', '2026-11-08 21:00:00', NULL),
    (2, 3, 3, 'Pica ishte e mirë, por shërbimi ishte i ngadaltë dhe na harruan pijet.', 'pending', '2026-12-12 20:30:00', NULL),
    (3, 4, 4, 'Trofta në skarë ishte e freskët dhe e pjekur mirë. Vend shumë i qetë pranë ujit.', 'approved', '2026-10-25 15:15:00', NULL),
    (3, 5, 4, 'Peshk i mirë dhe çmime normale. Sallata me rukola ishte pak e thjeshtë.', 'approved', '2026-11-14 14:00:00', NULL),
    (4, 3, 5, 'Qebapat më të mirë në qytet. Buka e nxehtë dhe ajvari i bëjnë të veçantë.', 'approved', '2026-10-19 13:00:00', NULL),
    (4, 2, 4, 'Shpejt, mirë dhe lirë. Mund të ishte pak më pak zhurmë brenda.', 'approved', '2026-11-05 12:30:00', NULL),
    (4, 4, 2, 'Vizitoni faqen time për oferta speciale dhe kode zbritjeje!!!', 'rejected', '2026-11-22 10:10:00', NULL),
    (5, 5, 5, 'Makiato i fortë dhe bakllava e freskët. Vendi im i preferuar për të punuar.', 'approved', '2026-10-28 10:45:00', NULL),
    (5, 4, 4, 'Trileçja ishte shumë e mirë, por wifi binte shpesh.', 'pending', '2026-12-13 16:20:00', NULL),
    (6, 3, 4, 'Mish i butë dhe perime të shijshme. Oborri me hardhi është shumë i këndshëm.', 'approved', '2026-11-11 19:50:00', NULL),
    (7, 2, 3, 'Pasta ishte në rregull, por rizotoja doli pak e kripur.', 'approved', '2026-11-16 20:40:00', NULL),
    (7, 4, 4, 'Darkë e qetë dhe ambient i ngrohtë. Vera e shtëpisë ishte e mirë.', 'approved', '2026-11-29 21:15:00', NULL),
    (7, 5, 4, 'Pica me brumë të hollë ishte e shkëlqyer. Do ta provoj edhe pastën herën tjetër.', 'pending', '2026-12-14 19:00:00', NULL);

INSERT INTO posts (restaurant_id, user_id, title, content, status, created_at) VALUES
    (1, 1, 'Oda e Gjyshes: drekë si në shtëpi',
     'Oda e Gjyshes nuk përpiqet të jetë moderne. Hyn, ulesh në sofër dhe të vjen era e flisë që piqet nën saç. Pikërisht kjo e bën të veçantë.\n\nProvuam flinë, tavën e kosit dhe pitën me spinaq. Flija kishte shtresa të holla e të barabarta, ndërsa tava doli me kore të artë dhe mish shumë të butë.\n\nNëse shkoni në fundjavë, rezervoni më herët. Për familjet me fëmijë ka edhe tavolina të zakonshme.',
     'published', '2026-11-04 09:30:00'),
    (4, 1, 'Çfarë të porositni te Qebaptorja te Ura',
     'Qebaptorja te Ura është vendi ku shkon kur do diçka të shpejtë e të mirë. Menyja është e shkurtër, por çdo gjë në të bëhet me kujdes.\n\nPorosia jonë: dhjetë qebapa me qepë, një pleskavicë e mbushur me djathë dhe sallatë shope. Buka vjen e nxehtë nga furra dhe ajvari i shtëpisë është arsyeja pse njerëzit kthehen.\n\nVendi mbushet në drekë, prandaj shkoni para orës 12 ose pas orës 14.',
     'published', '2026-11-18 11:00:00'),
    (5, 1, 'Një pasdite me kafe dhe bakllava te Kafe Qilimi',
     'Kafe Qilimi duket si dhoma e ndenjes e dikujt që mbledh qilima të vjetër. Muret janë plot ngjyra, por atmosfera mbetet e qetë.\n\nMakiatoja është e fortë dhe e balancuar. Bakllavaja me arra bëhet çdo mëngjes dhe nuk është tepër e ëmbël, ndërsa trileçja ka karamel të bërë në vend.\n\nGjatë ditës shumë njerëz punojnë me laptop, kështu që nëse kërkoni bisedë të zhurmshme, ejani në mbrëmje.',
     'published', '2026-12-02 15:45:00'),
    (8, 1, 'Peshku i Liqenit hap sezonin e verës',
     'Draft: artikull për hapjen e sezonit në prill. Shto foto dhe menynë e re para se ta publikosh.',
     'draft', '2026-12-10 10:00:00');
