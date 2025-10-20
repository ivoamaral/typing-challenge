<?php

namespace Database\Seeders;

use App\Models\Passage;
use Illuminate\Database\Seeder;

class PassageSeeder extends Seeder
{
    public function run(): void
    {
        $passages = [
            [
                'title' => 'The Art of Programming',
                'content' => 'Programming is more than just writing code. It is about solving problems and creating solutions that make life easier. A good programmer thinks about the user experience, considers edge cases, and writes maintainable code. Testing is crucial to ensure reliability. Documentation helps others understand your work. Collaboration with teammates brings diverse perspectives. Learning new technologies keeps skills sharp. Debugging teaches patience and attention to detail. Code reviews improve quality and share knowledge. Every line of code is an opportunity to learn something new.',
            ],
            [
                'title' => 'Learning to Type Fast',
                'content' => 'Touch typing is a valuable skill in the digital age. It allows you to type without looking at the keyboard, increasing both speed and accuracy. Regular practice is essential for improvement. Start by learning the home row keys where your fingers naturally rest. Gradually expand to other keys while maintaining proper finger placement. Focus on accuracy before speed. Muscle memory develops over time with consistent practice. Online typing tests can track your progress. Set realistic goals and celebrate small victories. With dedication, anyone can become a proficient typist.',
            ],
            [
                'title' => 'The Power of Persistence',
                'content' => 'Success rarely comes overnight. It is the result of consistent effort and unwavering determination. When faced with challenges, resilient people find ways to adapt and overcome. They view failures as learning opportunities rather than setbacks. Small daily improvements compound into significant achievements over time. Building good habits creates momentum. Staying focused on long term goals helps navigate short term difficulties. Surrounding yourself with supportive people provides encouragement. Remember that every expert was once a beginner. Keep moving forward, even when progress seems slow.',
            ],
            [
                'title' => 'The Digital Revolution',
                'content' => 'Technology has transformed how we live, work, and communicate. The internet connects billions of people across the globe instantly. Smartphones put powerful computers in our pockets. Cloud computing enables access to data anywhere. Artificial intelligence is automating complex tasks. Social media has changed how we share information and stay connected. E-commerce has revolutionized shopping experiences. Digital tools enhance productivity and creativity. However, these advances also bring challenges like privacy concerns and digital addiction. Finding balance in our digital lives is increasingly important.',
            ],
            [
                'title' => 'The Scientific Method',
                'content' => 'Science advances through careful observation and rigorous testing. The scientific method begins with asking questions about the natural world. Researchers form hypotheses to explain phenomena. Experiments are designed to test these predictions. Data is collected and analyzed objectively. Results either support or contradict the hypothesis. Peer review ensures quality and accuracy. Reproducibility confirms findings across different studies. Scientists build upon previous work, expanding human knowledge. This systematic approach has led to countless discoveries and innovations that shape our modern world.',
            ],
        ];

        foreach ($passages as $passage) {
            Passage::create([
                'title' => $passage['title'],
                'content' => $passage['content'],
                'word_count' => str_word_count($passage['content']),
                'char_count' => mb_strlen($passage['content']),
            ]);
        }

        // Add some more using factory for variety
        Passage::factory()->count(15)->create();
    }
}
