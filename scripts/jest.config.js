
module.exports = {
    // The root is the repository, the coverage only measures the files inside the root
    rootDir: '..',
    testEnvironment: 'jsdom',
    setupFiles: ['<rootDir>/ujest/lib/jest.setup.js'],
    roots: ['<rootDir>/ujest'],
    testMatch: ['**/test_*.js'],
    collectCoverage: true,
    // The babel provider does not instrument the files outside the current directory
    coverageProvider: 'v8',
    coverageReporters: ['json'],
    coverageDirectory: '/tmp/nyc_output/jest',
    maxWorkers: 1,
};
