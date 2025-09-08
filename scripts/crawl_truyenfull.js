import puppeteer from 'puppeteer';
import { exec } from 'child_process';
import { promisify } from 'util';
import fs from 'fs/promises';
import path from 'path';
import { fileURLToPath } from 'url';

const execAsync = promisify(exec);
const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);
const rootDir = path.resolve(__dirname, '..');

// Xử lý tham số dòng lệnh
const args = process.argv.slice(2);
let limit = 30;
let pages = 2;
let chaptersLimit = 5;
let crawlChapters = true;
let crawlAllChapters = false; // Mặc định không cào tất cả các chương
let updateChapterInfo = false; // Mặc định không cập nhật thông tin chương

for (let i = 0; i < args.length; i++) {
  const arg = args[i];
  if (arg.startsWith('--limit=')) {
    const limitValue = parseInt(arg.split('=')[1]);
    if (!isNaN(limitValue) && limitValue > 0) {
      limit = limitValue;
    }
  } else if (arg.startsWith('--pages=')) {
    const pagesValue = parseInt(arg.split('=')[1]);
    if (!isNaN(pagesValue) && pagesValue > 0) {
      pages = pagesValue;
    }
  } else if (arg.startsWith('--chapters=')) {
    const chaptersValue = parseInt(arg.split('=')[1]);
    if (!isNaN(chaptersValue)) {
      chaptersLimit = chaptersValue;
      crawlChapters = chaptersValue > 0;
      // Nếu số chương là -1, cào tất cả các chương
      if (chaptersValue === -1) {
        crawlAllChapters = true;
        crawlChapters = true;
      }
    }
  } else if (arg === '--no-chapters') {
    crawlChapters = false;
    chaptersLimit = 0;
    crawlAllChapters = false;
  } else if (arg === '--all-chapters') {
    crawlAllChapters = true;
    crawlChapters = true;
    chaptersLimit = -1;
  } else if (arg === '--update-chapter-info') {
    updateChapterInfo = true;
  }
}

// Hàm chuyển đổi chuỗi thành slug
function slugify(text) {
  return text
    .toString()
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()
    .trim()
    .replace(/\s+/g, '-')
    .replace(/[^\w-]+/g, '')
    .replace(/--+/g, '-');
}

// Hàm lưu dữ liệu truyện vào cơ sở dữ liệu thông qua Artisan command
async function saveStoriesToDatabase(stories) {
  const tempFilePath = path.join(__dirname, 'temp_stories.json');

  try {
    // Lưu dữ liệu tạm thời vào file JSON
    await fs.writeFile(tempFilePath, JSON.stringify(stories));

    console.log(`Đã lưu dữ liệu truyện vào file tạm: ${tempFilePath}`);

    // Tự động import vào database
    const artisanPath = path.join(rootDir, 'artisan');
    console.log(`Đang import dữ liệu truyện vào database...`);

    try {
      const { stdout, stderr } = await execAsync(`php ${artisanPath} story:import ${tempFilePath}`);
      console.log('Kết quả import truyện:');
      console.log(stdout);
      if (stderr) console.error('Lỗi:', stderr);
    } catch (error) {
      console.error('Lỗi khi import dữ liệu truyện:', error.message);
      console.log(`Để import thủ công, hãy chạy lệnh:`);
      console.log(`php artisan story:import ${tempFilePath}`);
    }
  } catch (error) {
    console.error('Lỗi khi lưu dữ liệu truyện:', error);
    process.exit(1);
  }
}

// Hàm để lấy thông tin truyện từ database (bao gồm thông tin về chương đã cào)
async function getStoriesFromDatabase() {
  try {
    const artisanPath = path.join(rootDir, 'artisan');
    const tempFilePath = path.join(__dirname, 'temp_stories_db.json');

    // Gọi command để xuất thông tin truyện ra file tạm
    console.log(`Đang lấy thông tin truyện từ database...`);
    const { stdout, stderr } = await execAsync(`php ${artisanPath} story:export ${tempFilePath}`);

    if (stderr) {
      console.error('Lỗi khi lấy thông tin truyện:', stderr);
      return {};
    }

    // Đọc file tạm
    try {
      // Kiểm tra xem file có tồn tại không
      await fs.access(tempFilePath);

      // File tồn tại, đọc nội dung
      const jsonContent = await fs.readFile(tempFilePath, 'utf8');
      const stories = JSON.parse(jsonContent);

      // Chuyển đổi thành object với key là url nguồn để dễ tra cứu
      const storiesMap = {};
      stories.forEach(story => {
        if (story.meta && story.meta.source) {
          storiesMap[story.meta.source] = story;
        }
      });

      return storiesMap;
    } catch (error) {
      // File không tồn tại hoặc không thể đọc
      console.error('Không thể đọc file temp_stories_db.json:', error.message);
      return {};
    }
  } catch (error) {
    console.error('Lỗi khi lấy thông tin truyện từ database:', error.message);
    return {};
  }
}

// Hàm lưu dữ liệu chương vào cơ sở dữ liệu thông qua Artisan command
async function saveChaptersToDatabase(chapters) {
  if (!chapters || chapters.length === 0) {
    console.log('Không có chương nào để import.');
    return;
  }

  const tempFilePath = path.join(__dirname, 'temp_chapters.json');

  try {
    // Lưu dữ liệu tạm thời vào file JSON
    await fs.writeFile(tempFilePath, JSON.stringify(chapters));

    console.log(`Đã lưu dữ liệu ${chapters.length} chương vào file tạm: ${tempFilePath}`);

    // Tự động import vào database
    const artisanPath = path.join(rootDir, 'artisan');
    console.log(`Đang import dữ liệu chương vào database...`);

    try {
      const { stdout, stderr } = await execAsync(`php ${artisanPath} chapter:import ${tempFilePath}`);
      console.log('Kết quả import chương:');
      console.log(stdout);
      if (stderr) console.error('Lỗi:', stderr);
    } catch (error) {
      console.error('Lỗi khi import dữ liệu chương:', error.message);
      console.log(`Để import thủ công, hãy chạy lệnh:`);
      console.log(`php artisan chapter:import ${tempFilePath}`);
    }
  } catch (error) {
    console.error('Lỗi khi lưu dữ liệu chương:', error);
  }
}

// Hàm cào dữ liệu truyện từ một trang
async function scrapeStoriesFromPage(page, url) {
  console.log(`Đang cào dữ liệu từ trang: ${url}`);

  // Truy cập vào trang danh sách truyện
  await page.goto(url, {
    waitUntil: 'domcontentloaded',
    timeout: 60000
  });

  // Đợi cho các phần tử truyện được tải
  await page.waitForSelector('.list-truyen .row', { timeout: 10000 });

  // Lấy danh sách truyện từ trang chính
  const stories = await page.evaluate(() => {
    const storyElements = document.querySelectorAll('.list-truyen .row');

    return Array.from(storyElements).map(storyElement => {
      const titleElement = storyElement.querySelector('.truyen-title a');
      const imageElement = storyElement.querySelector('img');
      const imageUrl = imageElement ? imageElement.getAttribute('src') : '';

      return {
        title: titleElement?.textContent.trim() || '',
        url: titleElement?.href || '',
        image: imageUrl || '',
        chapterInfo: storyElement.querySelector('.chapter-text')?.textContent.trim() || ''
      };
    }).filter(story => story.title && story.url); // Loại bỏ các kết quả không hợp lệ
  });

  return stories;
}

// Hàm lấy danh sách chương của truyện
async function getChapterList(page, storyUrl) {
  console.log(`Đang lấy danh sách chương từ: ${storyUrl}`);

  // Mở trang chi tiết truyện
  await page.goto(storyUrl, {
    waitUntil: 'domcontentloaded',
    timeout: 30000
  });

  // Đợi cho danh sách chương được tải
  await page.waitForSelector('#list-chapter', { timeout: 10000 }).catch(() =>
    console.log('Không tìm thấy danh sách chương'));

  // Lấy danh sách chương
  const chapterList = await page.evaluate(() => {
    const chapterElements = document.querySelectorAll('#list-chapter a');

    return Array.from(chapterElements).map(chapterElement => {
      return {
        title: chapterElement.textContent.trim(),
        url: chapterElement.href
      };
    });
  });

  // Sắp xếp lại danh sách chương theo thứ tự tăng dần (chương 1, 2, 3, ...)
  const sortedChapterList = chapterList.sort((a, b) => {
    // Trích xuất số chương từ tiêu đề
    const getChapterNumber = (title) => {
      const match = title.match(/Chương\s+(\d+)/i);
      return match ? parseInt(match[1]) : 0;
    };

    const aNum = getChapterNumber(a.title);
    const bNum = getChapterNumber(b.title);

    return aNum - bNum; // Sắp xếp tăng dần
  });

  return sortedChapterList;
}

// Kiểm tra xem danh sách chương có nhiều trang không và lấy tổng số trang
async function getChapterPages(page) {
  try {
    const hasPagination = await page.evaluate(() => {
      return document.querySelector('.pagination') !== null;
    });

    if (!hasPagination) return 1;

    const totalPages = await page.evaluate(() => {
      const paginationItems = document.querySelectorAll('.pagination li');
      // Kiểm tra nút cuối cùng trước nút "Trang tiếp"
      const lastPageItem = paginationItems[paginationItems.length - 2];
      if (lastPageItem && lastPageItem.textContent) {
        const pageNumber = parseInt(lastPageItem.textContent.trim());
        return !isNaN(pageNumber) ? pageNumber : 1;
      }
      return 1;
    });

    return totalPages;
  } catch (error) {
    console.error('Lỗi khi kiểm tra phân trang chương:', error.message);
    return 1;
  }
}

// Hàm lấy tất cả các chương từ tất cả các trang
async function getAllChapters(page, storyUrl) {
  let allChapters = [];
  let currentPage = 1;

  // Mở trang chi tiết truyện trang đầu tiên
  await page.goto(storyUrl, {
    waitUntil: 'domcontentloaded',
    timeout: 30000
  });

  // Kiểm tra số trang chương
  const totalPages = await getChapterPages(page);
  console.log(`Truyện có ${totalPages} trang chương.`);

  // Lấy chương từ trang đầu tiên
  let chaptersPage1 = await getChapterList(page, storyUrl);
  allChapters = [...chaptersPage1];

  // Nếu có nhiều trang, lấy chương từ các trang còn lại
    for (let pageNum = 2; pageNum <= totalPages; pageNum++) {
      const nextPageUrl = `${storyUrl}trang-${pageNum}/`;
      console.log(`Đang lấy danh sách chương từ trang ${pageNum}/${totalPages}: ${nextPageUrl}`);

      await page.goto(nextPageUrl, {
        waitUntil: 'domcontentloaded',
        timeout: 30000
      });

      const chaptersNextPage = await getChapterList(page, nextPageUrl);
      allChapters = [...allChapters, ...chaptersNextPage];

      // Đợi giữa các request để tránh bị chặn
      await new Promise(r => setTimeout(r, 1000));
    }

  console.log(`Tổng cộng tìm thấy ${allChapters.length} chương.`);
  return allChapters;
}

// Hàm lấy nội dung của một chương
async function getChapterContent(page, chapter, storyId, storySlug) {
  console.log(`Đang cào chương/trang: ${chapter.title}`);

  try {
    // Mở trang chi tiết chương
    await page.goto(chapter.url, {
      waitUntil: 'domcontentloaded',
      timeout: 30000
    });

    // Đợi cho nội dung chương được tải
    await page.waitForSelector('#chapter-c', { timeout: 10000 }).catch(() =>
      console.log('Không tìm thấy nội dung chương'));

    // Lấy nội dung chương
    const content = await page.evaluate(() => {
      const contentElement = document.querySelector('#chapter-c');
      return contentElement ? contentElement.innerHTML.trim() : '';
    });

    if (!content) {
      console.log(`Không tìm thấy nội dung cho chương: ${chapter.title}`);
      return null;
    }

    // Tạo slug cho chương
    const chapterSlug = slugify(chapter.title);

    // Tạo đối tượng meta cho chương
    const meta = {
      source: chapter.url,
      sourceId: chapter.url.split('/').pop(),
      chapter_url: chapter.url, // URL đầy đủ của chương
      chapter_path: new URL(chapter.url).pathname // Chỉ lấy phần path của URL
    };

    // Tạo đối tượng chương
    return {
      story_id: storyId,
      title: chapter.title,
      slug: `${storySlug}-${chapterSlug}`,
      content: content,
      meta: meta
    };
  } catch (error) {
    console.error(`Lỗi khi cào chương "${chapter.title}":`, error.message);
    return null;
  }
}

// Hàm lấy chi tiết truyện
async function getStoryDetails(page, story) {
  console.log(`Đang xử lý truyện: ${story.title}`);

  try {
    // Mở trang chi tiết truyện
    await page.goto(story.url, {
      waitUntil: 'domcontentloaded',
      timeout: 30000
    });

    // Đợi cho các phần tử truyện được tải
    await page.waitForSelector('.desc-text', { timeout: 10000 }).catch(() => console.log('Không tìm thấy phần tử mô tả'));

    // Lấy thông tin chi tiết từ trang
    const details = await page.evaluate(() => {
      const descriptionElement = document.querySelector('.desc-text');
      const authorElement = document.querySelector('.info a[itemprop="author"]');
      const categoryElements = document.querySelectorAll('.info a[itemprop="genre"]');
      const statusElement = document.querySelector('.info div:nth-child(4) span');
      const imageElement = document.querySelector('.books img');

      // Lấy URL hình ảnh từ trang chi tiết (để đảm bảo có hình ảnh)
      const imageUrl = imageElement ? imageElement.getAttribute('src') : '';

      // Lấy danh sách thể loại
      const categories = Array.from(categoryElements || []).map(el => el?.textContent?.trim() || '');

      // Xác định trạng thái hoàn thành của truyện
      const status = statusElement?.textContent?.trim() || '';
      const isDone = status.includes('Hoàn thành') || status.includes('Full');

      return {
        description: descriptionElement?.textContent?.trim() || 'Không có mô tả',
        author: authorElement?.textContent?.trim() || 'Không rõ',
        categories: categories,
        isDone: isDone,
        imageUrl: imageUrl
      };
    });

    // Tạo đường dẫn slug từ tiêu đề
    const slug = slugify(story.title);

    // Tạo đối tượng meta chứa thông tin bổ sung
    const meta = {
      author: details.author,
      categories: details.categories,
      source: story.url,
      sourceId: story.url.split('/').pop()
    };

    // Sử dụng hình ảnh từ trang chi tiết nếu có, nếu không thì dùng hình ảnh từ trang danh sách
    const imageUrl = details.imageUrl || story.image;

    // Tạo đối tượng truyện
    return {
      title: story.title,
      slug: slug,
      description: details.description,
      image: imageUrl,
      meta: meta,
      likes: 0,
      dislikes: 0,
      views: 0,
      comments: 0,
      follows: 0,
      is_done: details.isDone
    };
  } catch (error) {
    console.error(`Lỗi khi xử lý truyện "${story.title}":`, error.message);
    return null;
  }
}

// Hàm để cập nhật thông tin chương trong database
async function updateChapterInfoInDatabase() {
  try {
    const artisanPath = path.join(rootDir, 'artisan');
    console.log(`Đang cập nhật thông tin chương trong database...`);

    try {
      const { stdout, stderr } = await execAsync(`php ${artisanPath} chapter:update-info`);
      console.log('Kết quả cập nhật thông tin chương:');
      console.log(stdout);
      if (stderr) console.error('Lỗi:', stderr);
    } catch (error) {
      console.error('Lỗi khi cập nhật thông tin chương:', error.message);
    }
  } catch (error) {
    console.error('Lỗi khi cập nhật thông tin chương:', error);
  }
}

(async () => {
  console.log(`Bắt đầu cào dữ liệu từ truyenfull.vision (${pages} trang, tối đa ${limit} truyện, ${crawlChapters ? (crawlAllChapters ? 'tất cả các chương' : chaptersLimit + ' chương mỗi truyện') : 'không cào chương'})...`);

  // Khởi tạo trình duyệt
  const browser = await puppeteer.launch({
    headless: "new", // Sử dụng headless mode mới
    args: ['--no-sandbox', '--disable-setuid-sandbox']
  });

  const page = await browser.newPage();

  // Cài đặt viewport
  await page.setViewport({ width: 1280, height: 800 });

  // Lấy thông tin truyện từ database để kiểm tra đã từng cào hay chưa
  const existingStoriesMap = await getStoriesFromDatabase();
  console.log(`Đã lấy thông tin ${Object.keys(existingStoriesMap).length} truyện từ database`);

  const allStories = [];

  // Cào dữ liệu từ nhiều trang
  for (let pageNum = 1; pageNum <= pages; pageNum++) {
    const url = pageNum === 1
      ? 'https://truyenfull.vision/danh-sach/truyen-moi/'
      : `https://truyenfull.vision/danh-sach/truyen-moi/trang-${pageNum}/`;

    const pageStories = await scrapeStoriesFromPage(page, url);
    console.log(`Tìm thấy ${pageStories.length} truyện trên trang ${pageNum}`);

    allStories.push(...pageStories);

    // Nếu đã đủ số lượng truyện thì dừng
    if (allStories.length >= limit) {
      break;
    }

    // Đợi giữa các request để tránh bị chặn
    await new Promise(r => setTimeout(r, 3000));
  }

  // Giới hạn số lượng truyện cần xử lý
  const limitedStories = allStories.slice(0, limit);

  console.log(`Tổng cộng tìm thấy ${allStories.length} truyện, xử lý ${limitedStories.length} truyện...`);

  const detailedStories = [];
  const allChapters = [];

  // Lấy chi tiết cho từng truyện
  for (let i = 0; i < limitedStories.length; i++) {
    const story = limitedStories[i];
    console.log(`Đang xử lý truyện ${i+1}/${limitedStories.length}: ${story.title}`);

    const storyDetails = await getStoryDetails(page, story);

    if (storyDetails) {
      // Kiểm tra xem truyện đã tồn tại trong DB chưa
      const existingStory = existingStoriesMap[story.url];

      // Cập nhật thông tin truyện
      if (existingStory) {
        console.log(`Truyện "${story.title}" đã tồn tại trong database (ID: ${existingStory.id})`);
        // Cập nhật meta của truyện để lưu thông tin cào mới nhất
        storyDetails.meta = {
          ...storyDetails.meta,
          id: existingStory.id,
          last_crawled_at: new Date().toISOString(),
          previous_crawled_data: existingStory.meta ? existingStory.meta : {}
        };
      }

      // Thêm vào danh sách truyện chi tiết
      detailedStories.push(storyDetails);

      // Cào chương nếu được yêu cầu
      if (crawlChapters) {
        let chapterList = [];

        if (crawlAllChapters) {
          // Lấy tất cả chương từ tất cả các trang
          chapterList = await getAllChapters(page, story.url);
        } else {
          // Lấy danh sách chương từ trang đầu tiên
          chapterList = await getChapterList(page, story.url);

          // Giới hạn số lượng chương cần cào
          chapterList = chapterList.slice(0, chaptersLimit);
        }

        console.log(`Tìm thấy ${chapterList.length} chương${crawlAllChapters ? '' : `, cào ${chapterList.length} chương đầu tiên`}...`);

        // Lọc ra những chương chưa được cào
        let chaptersToProcess = chapterList;

        // Nếu truyện đã tồn tại, chỉ cào những chương mới
        if (existingStory && existingStory.meta && existingStory.meta.last_chapter_url) {
          const lastChapterUrl = existingStory.meta.last_chapter_url;
          console.log(`Chương cuối cùng đã cào: "${existingStory.meta.last_chapter_title}" (${lastChapterUrl})`);

          // Tìm index của chương cuối cùng đã cào
          const lastChapterIndex = chapterList.findIndex(c => {
            // So sánh phần path của URL
            const chapterPath = new URL(c.url).pathname;
            const lastChapterPath = new URL(lastChapterUrl).pathname;
            return chapterPath === lastChapterPath;
          });

          if (lastChapterIndex !== -1) {
            // Chỉ lấy những chương mới (sau chương đã cào)
            chaptersToProcess = chapterList.slice(lastChapterIndex + 1);
            console.log(`Tìm thấy ${chaptersToProcess.length} chương mới cần cào`);
          } else {
            console.log(`Không tìm thấy chương cũ trong danh sách hiện tại, sẽ cào lại tất cả`);
          }
        } else {
          console.log(`Không có thông tin về chương cũ, sẽ cào tất cả ${chaptersToProcess.length} chương`);
        }

        // Đảm bảo giới hạn số lượng chương cào nếu không phải cào tất cả
        if (!crawlAllChapters && chaptersToProcess.length > chaptersLimit) {
          chaptersToProcess = chaptersToProcess.slice(0, chaptersLimit);
          console.log(`Giới hạn cào ${chaptersLimit} chương mới`);
        }

        // Sắp xếp lại danh sách chương theo thứ tự tăng dần dựa vào số chương
        chaptersToProcess.sort((a, b) => {
          // Trích xuất số chương từ tiêu đề
          const getChapterNumber = (title) => {
            const match = title.match(/Chương\s+(\d+)/i);
            return match ? parseInt(match[1]) : 0;
          };

          const aNum = getChapterNumber(a.title);
          const bNum = getChapterNumber(b.title);

          return aNum - bNum; // Sắp xếp tăng dần
        });

        let storyId = existingStory ? existingStory.id : 0;

        // Cào chi tiết từng chương
        for (let j = 0; j < chaptersToProcess.length; j++) {
          const chapter = chaptersToProcess[j];

          // Trích xuất số chương từ tiêu đề để xác định index chính xác
          const getChapterNumber = (title) => {
            const match = title.match(/Chương\s+(\d+)/i);
            return match ? parseInt(match[1]) : j + 1; // Nếu không tìm thấy số, dùng thứ tự mặc định
          };

          const currentIndex = getChapterNumber(chapter.title);

          console.log(`Đang cào chương ${j+1}/${chaptersToProcess.length}: "${chapter.title}" (index: ${currentIndex})`);
          const chapterDetail = await getChapterContent(page, chapter, storyId, storyDetails.slug);

          if (chapterDetail) {
            // Thêm thông tin index và số thứ tự
            chapterDetail.index = currentIndex;

            // Thêm vào danh sách chương
            allChapters.push({
              ...chapterDetail,
              story_title: storyDetails.title // Thêm tiêu đề truyện để dễ dàng xác định story_id khi import
            });
          }

          // Đợi giữa các request để tránh bị chặn
          await new Promise(r => setTimeout(r, 1000));
        }

        // Nếu đã cào ít nhất một chương, cập nhật thông tin chương mới nhất vào meta
        if (chaptersToProcess.length > 0) {
          // Tìm chương có số index lớn nhất
          const getChapterNumber = (title) => {
            const match = title.match(/Chương\s+(\d+)/i);
            return match ? parseInt(match[1]) : 0;
          };

          // Sắp xếp để tìm chương có số lớn nhất
          const sortedChapters = [...chaptersToProcess].sort((a, b) => {
            return getChapterNumber(b.title) - getChapterNumber(a.title);
          });

          const newestChapter = sortedChapters[0]; // Lấy chương có số lớn nhất
          storyDetails.meta.last_chapter_title = newestChapter.title;
          storyDetails.meta.last_chapter_url = newestChapter.url;
        }
      }
    }

    // Đợi giữa các request để tránh bị chặn
    await new Promise(r => setTimeout(r, 2000));
  }

  // Nếu yêu cầu cập nhật thông tin chương, thực hiện nó sau khi import dữ liệu
  if (updateChapterInfo) {
    await updateChapterInfoInDatabase();
  }

  await browser.close();
  console.log(`Đã hoàn thành việc cào dữ liệu cho ${detailedStories.length} truyện và ${allChapters.length} chương.`);

  // Lưu dữ liệu truyện vào cơ sở dữ liệu
  await saveStoriesToDatabase(detailedStories);

  // Lưu dữ liệu chương vào cơ sở dữ liệu
  if (allChapters.length > 0) {
    await saveChaptersToDatabase(allChapters);
  }
})();
